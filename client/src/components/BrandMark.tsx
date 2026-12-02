import { E_PATH } from "@/screening/optotype";

/**
 * The ReaderOps mark: the tumbling E from the test, white on the accent, matching the
 * installed app icon (public/icons/icon.svg). Decorative: the name next to it is the label.
 */
export function BrandMark({ size }: { size: number }) {
  return (
    <svg
      width={size}
      height={size}
      viewBox="-2.5 -2.5 10 10"
      aria-hidden="true"
      focusable="false"
      className="shrink-0 rounded-control"
    >
      <rect x="-2.5" y="-2.5" width="10" height="10" className="fill-accent" />
      <path d={E_PATH} className="fill-surface" />
    </svg>
  );
}
