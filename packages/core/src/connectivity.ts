/**
 * Whether the app can reach the network, for the offline banner (#64).
 *
 * `navigator.onLine === false` is reliable, but `true` only means the phone has some network
 * link: with a used-up data bundle it stays "online" while nothing loads (MDN). So a failed
 * API request also counts, until the next request succeeds or the browser fires `online`.
 * There is no background polling: it would spend the distributor's mobile data.
 */

/** offline: the phone has no network. unreachable: it has one, but our requests fail. */
export type Connectivity = "online" | "offline" | "unreachable";

const listeners = new Set<() => void>();
let requestFailed = false;

function notify() {
  listeners.forEach((listener) => listener());
}

function handleOnline() {
  requestFailed = false;
  notify();
}

/** Called by the API client when a request could not reach the server. */
export function reportNetworkFailure() {
  if (requestFailed) return;
  requestFailed = true;
  notify();
}

/** Called by the API client whenever a response arrives, whatever its status. */
export function reportNetworkSuccess() {
  if (!requestFailed) return;
  requestFailed = false;
  notify();
}

export function getConnectivity(): Connectivity {
  if (typeof navigator !== "undefined" && navigator.onLine === false) {
    return "offline";
  }
  return requestFailed ? "unreachable" : "online";
}

/** Subscribe in the shape React's useSyncExternalStore expects; returns the unsubscribe. */
export function subscribeToConnectivity(listener: () => void) {
  if (listeners.size === 0 && typeof window !== "undefined") {
    window.addEventListener("online", handleOnline);
    window.addEventListener("offline", notify);
  }
  listeners.add(listener);
  return () => {
    listeners.delete(listener);
    if (listeners.size === 0 && typeof window !== "undefined") {
      window.removeEventListener("online", handleOnline);
      window.removeEventListener("offline", notify);
    }
  };
}
