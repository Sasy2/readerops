"use client";

import { useRef, useState, type FormEvent } from "react";
import { Button } from "@readerops/ui/Button";
import { Input } from "@readerops/ui/Input";
import { useToast } from "@readerops/ui/Toast";
import { useApiErrorToast } from "@readerops/ui/useApiErrorToast";
import { ApiError, apiRequest } from "@readerops/core/api";
import {
  serverInviteErrors,
  validateInviteAdmin,
  type InviteAdminErrors,
} from "@/lib/inviteAdmin";

/**
 * Invite another admin (#103, A-52): POST /api/admin/admins. Supabase emails them a link to
 * set their password; they appear as an admin straight away. Field mistakes, including "this
 * email already has an account" from the server, show next to the field; any other failure
 * shows the shared API error toast (#65). `onInvited` lets the admin list show them.
 */
export function InviteAdminForm({ onInvited }: { onInvited?: () => void }) {
  const showToast = useToast();
  const showApiError = useApiErrorToast();

  const [fullName, setFullName] = useState("");
  const [email, setEmail] = useState("");
  const [errors, setErrors] = useState<InviteAdminErrors>({});
  const [sending, setSending] = useState(false);
  const nameField = useRef<HTMLInputElement>(null);
  const emailField = useRef<HTMLInputElement>(null);

  function focusFirstError(found: InviteAdminErrors) {
    if (found.fullName) nameField.current?.focus();
    else if (found.email) emailField.current?.focus();
  }

  async function submit(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();
    if (sending) return;

    const found = validateInviteAdmin(fullName, email);
    setErrors(found);
    if (found.fullName || found.email) return focusFirstError(found);

    setSending(true);
    try {
      await apiRequest("/api/admin/admins", {
        method: "POST",
        body: { full_name: fullName.trim(), email: email.trim() },
      });
      showToast(`Invitation sent to ${email.trim()}`);
      setFullName("");
      setEmail("");
      onInvited?.();
    } catch (error) {
      if (error instanceof ApiError && error.code === "validation_failed") {
        const fromServer = serverInviteErrors(error.details);
        setErrors(fromServer);
        focusFirstError(fromServer);
      } else {
        showApiError(error);
      }
    } finally {
      setSending(false);
    }
  }

  return (
    <form noValidate onSubmit={submit} className="flex flex-col gap-5">
      <div className="grid gap-5 md:grid-cols-2">
        <Input
          ref={nameField}
          label="Full name"
          name="full_name"
          autoComplete="off"
          value={fullName}
          onChange={(event) => setFullName(event.target.value)}
          error={errors.fullName}
        />
        <Input
          ref={emailField}
          label="Email address"
          hint="They get an email to set their password"
          type="email"
          name="email"
          inputMode="email"
          autoCapitalize="none"
          spellCheck={false}
          autoComplete="off"
          value={email}
          onChange={(event) => setEmail(event.target.value)}
          error={errors.email}
        />
      </div>
      <div className="md:w-64">
        <Button type="submit" loading={sending}>
          {sending ? "Sending…" : "Send invitation"}
        </Button>
      </div>
    </form>
  );
}
