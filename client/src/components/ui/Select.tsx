import { useId, type Ref, type SelectHTMLAttributes } from "react";
import { Field, controlClassName, describedBy } from "./Field";

export type SelectProps = SelectHTMLAttributes<HTMLSelectElement> & {
  /** Visible label. Required: a field without one cannot be understood or read aloud. */
  label: string;
  /** Short help shown under the label. */
  hint?: string;
  /** What is wrong and how to fix it. Also marks the field as invalid. */
  error?: string;
  ref?: Ref<HTMLSelectElement>;
};

/**
 * Native `<select>` with a linked label, hint and error. Deliberately not a custom dropdown:
 * on Android it opens the system picker with large rows, and TalkBack announces it correctly.
 * Pass `<option>` elements as children.
 */
export function Select({
  label,
  hint,
  error,
  id,
  className = "",
  children,
  ...props
}: SelectProps) {
  const generatedId = useId();
  const controlId = id ?? generatedId;
  const ids = {
    control: controlId,
    hint: `${controlId}-hint`,
    error: `${controlId}-error`,
  };

  return (
    <Field ids={ids} label={label} hint={hint} error={error}>
      <select
        id={controlId}
        aria-invalid={error ? true : undefined}
        aria-describedby={describedBy(ids, hint, error)}
        className={`${controlClassName(Boolean(error))} ${className}`}
        {...props}
      >
        {children}
      </select>
    </Field>
  );
}
