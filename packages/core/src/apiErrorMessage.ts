import { ApiError } from "./api";

/**
 * Turns any thrown value into one short sentence for the error toast (#65), so every screen
 * words failures the same way. Short, plain words: many users read slowly.
 */
export function apiErrorMessage(error: unknown): string {
  if (!(error instanceof ApiError)) return "Something went wrong. Try again.";

  switch (error.code) {
    case "network_error":
      // fetch fails the same way whether the phone or the server is offline; the browser
      // only knows about the phone, so blame the internet only when it says so.
      return isDeviceOffline()
        ? "No internet. Try again when you are connected."
        : "Cannot reach the server. Try again soon.";
    case "timeout":
      return "The server is taking too long. Try again.";
    case "server_error":
    case "service_unavailable":
      // A short reference a distributor can quote (e.g. on WhatsApp) to find the failure in the logs.
      return `${error.message} Ref ${error.requestId.slice(0, 8)}`;
    default:
      // docs/api.md: the server's message is short and safe to show.
      return error.message;
  }
}

function isDeviceOffline(): boolean {
  return typeof navigator !== "undefined" && navigator.onLine === false;
}
