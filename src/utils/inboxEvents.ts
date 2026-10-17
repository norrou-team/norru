type InboxRefreshListener = () => void;

const listeners = new Set<InboxRefreshListener>();

export function requestInboxRefresh() {
  for (const listener of listeners) listener();
}

export function subscribeInboxRefresh(listener: InboxRefreshListener) {
  listeners.add(listener);
  return () => listeners.delete(listener);
}
