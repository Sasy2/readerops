import { useId, type InputHTMLAttributes, type Ref } from "react";
import { Field, controlClassName, describedBy } from "./Field";

export type InputProps = InputHTMLAttributes<HTMLInputElement> & {
  /** Visible label. Required: a field without one cannot be understood or read aloud. */
  label: string;
  /** Short help shown under the label, e.g. the expected phone number format. */
  hint?: string;
  /** What is wrong and how to fix it. Also marks the field as invalid. */
  error?: string;
  ref?: Ref<HTMLInputElement>;
};

/** Text input with a linked label, hint and error message. */
export function Input({
  label,
  hint,
  error,
  id,
  className = "",
  ...props
}: InputProps) {
  const generatedId = useId();
  const controlId = id ?? generatedId;
  const ids = {
    control: controlId,
    hint: `${controlId}-hint`,
    error: `${controlId}-error`,
  };

  return (
    <Field ids={ids} label={label} hint={hint} error={error}>
      <input
        id={controlId}
        aria-invalid={error ? true : undefined}
        aria-describedby={describedBy(ids, hint, error)}
        className={`${controlClassName(Boolean(error))} ${className}`}
        {...props}
      />
    </Field>
  );
}
