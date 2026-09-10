import React, { createContext, useCallback, useContext, useEffect, useMemo, useState } from "react";

import { apiGetJson } from "../api/http";
import { endpoints } from "../api/endpoints";
import { useAuth } from "../auth/AuthContext";

type CartContextValue = {
  count: number;
  refresh: () => Promise<void>;
  setCount: (n: number) => void;
};

const CartContext = createContext<CartContextValue>({
  count: 0,
  refresh: async () => {},
  setCount: () => {},
});

export function CartProvider({ children }: { children: React.ReactNode }) {
  const { user, sessionId } = useAuth();
  const [count, setCount] = useState(0);

  const refresh = useCallback(async () => {
    if (!user) {
      setCount(0);
      return;
    }
    const res = await apiGetJson<{ success?: boolean; count?: number }>(
      endpoints.products.cartList.path,
      { sessionId, timeoutMs: 8000 }
    );
    if (res.ok && res.data?.success) {
      setCount(Number(res.data.count) || 0);
    }
  }, [user, sessionId]);

  useEffect(() => {
    refresh();
  }, [refresh]);

  const value = useMemo(() => ({ count, refresh, setCount }), [count, refresh]);
  return <CartContext.Provider value={value}>{children}</CartContext.Provider>;
}

export function useCart() {
  return useContext(CartContext);
}
