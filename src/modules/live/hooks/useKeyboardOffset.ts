import { useCallback, useEffect, useRef, useState, type RefObject } from "react";
import { Keyboard, Platform, type View } from "react-native";

/**
 * Hauteur à ajouter sous un bloc pour qu'il reste au-dessus du clavier.
 *
 * Calculée à partir de la position réelle de l'écran : si Android a déjà redimensionné la fenêtre,
 * le recouvrement est nul. Pendant l'ouverture, Android redimensionne la fenêtre en plusieurs fois :
 * appliquer chaque mesure faisait « monter puis redescendre » le champ. On attend donc une mesure
 * STABLE (deux relevés identiques) et on ne l'applique qu'une fois. `remeasure` permet à l'écran de
 * relancer la mesure quand sa taille change pendant que le clavier est ouvert.
 */
export function useKeyboardOffset(rootRef?: RefObject<View | null>) {
  const [offset, setOffset] = useState(0);
  const [visible, setVisible] = useState(false);
  const lastOffset = useRef(0);
  const kbTop = useRef(0);
  const open = useRef(false);
  const timer = useRef<ReturnType<typeof setTimeout> | null>(null);

  const apply = useCallback((value: number) => {
    const next = Math.max(0, Math.round(value));
    if (Math.abs(next - lastOffset.current) < 2) return;
    lastOffset.current = next;
    setOffset(next);
  }, []);

  /** Mesure jusqu'à obtenir deux valeurs identiques (au plus ~0,7 s), puis applique la valeur stable. */
  const settle = useCallback(() => {
    if (timer.current) clearTimeout(timer.current);
    const root = rootRef?.current;
    if (!root || !kbTop.current) return;
    let previous = Number.NaN;
    let tries = 0;
    const step = () => {
      root.measureInWindow((_x, y, _w, h) => {
        if (!open.current) return;
        const value = Math.max(0, y + h - kbTop.current);
        tries += 1;
        if (Math.abs(value - previous) < 2 || tries >= 9) {
          apply(value);
          return;
        }
        previous = value;
        timer.current = setTimeout(step, 70);
      });
    };
    step();
  }, [apply, rootRef]);

  useEffect(() => {
    const showEvt = Platform.OS === "ios" ? "keyboardWillShow" : "keyboardDidShow";
    const hideEvt = Platform.OS === "ios" ? "keyboardWillHide" : "keyboardDidHide";

    const show = Keyboard.addListener(showEvt, (e) => {
      const kbHeight = e.endCoordinates?.height ?? 0;
      kbTop.current = e.endCoordinates?.screenY ?? 0;
      open.current = true;
      setVisible(true);
      if (Platform.OS === "ios" || !rootRef?.current || !kbTop.current) {
        // iOS : la fenêtre ne change pas de taille, la hauteur du clavier est la bonne valeur, tout de suite.
        apply(Platform.OS === "ios" ? kbHeight : 0);
        return;
      }
      settle();
    });

    const hide = Keyboard.addListener(hideEvt, () => {
      open.current = false;
      if (timer.current) clearTimeout(timer.current);
      setVisible(false);
      apply(0);
    });

    return () => {
      show.remove();
      hide.remove();
      if (timer.current) clearTimeout(timer.current);
    };
  }, [apply, rootRef, settle]);

  const remeasure = useCallback(() => {
    if (open.current && Platform.OS === "android") settle();
  }, [settle]);

  return { offset, visible, remeasure };
}
