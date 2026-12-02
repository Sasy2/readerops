import Link from "next/link";
import type { ComponentProps } from "react";
import { buttonClassName, type ButtonVariant } from "./buttonStyles";

/**
 * A link that looks like `Button`, for actions that go to another page ("Go to home").
 * It is a real `<a>`, so it works before JavaScript loads and screen readers call it a link.
 */
export function ButtonLink({
  variant = "primary",
  className = "",
  ...props
}: ComponentProps<typeof Link> & { variant?: ButtonVariant }) {
  return <Link className={buttonClassName(variant, className)} {...props} />;
}
