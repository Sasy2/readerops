/**
 * Saves `file` on the device as `filename`, as if the user had clicked a download link, for
 * files made in the page or fetched with the bearer token (`apiDownload`).
 */
export function saveFile(file: Blob, filename: string): void {
  const url = URL.createObjectURL(file);
  const link = document.createElement("a");
  link.href = url;
  link.download = filename;
  link.click();
  // Revoking straight after click() can cancel the download in Chrome, so wait a moment.
  setTimeout(() => URL.revokeObjectURL(url), 1000);
}
