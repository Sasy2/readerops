"use client";

import { Plus, Trash2 } from "lucide-react";
import { Button } from "@readerops/ui/Button";
import { Input } from "@readerops/ui/Input";
import { Select } from "@readerops/ui/Select";
import { formatLensPower } from "@readerops/core/lensPower";
import type { ReceiptLine, ReceiptLineErrors } from "@/lib/stock";

export const EMPTY_LINE: ReceiptLine = { power: "", quantity: "" };

/**
 * One row per lens power: power, pairs, and Remove. Shared by every stock form (receive,
 * allocate, return, write off), so they all look and behave the same. `describePower` adds
 * context to an option, e.g. how many pairs are in the store.
 */
export function StockLines({
  lines,
  errors,
  powers,
  onChange,
  describePower,
}: {
  lines: ReceiptLine[];
  errors: ReceiptLineErrors[];
  powers: number[];
  onChange: (lines: ReceiptLine[], removedIndex?: number) => void;
  describePower?: (power: number) => string | undefined;
}) {
  function changeLine(index: number, change: Partial<ReceiptLine>) {
    onChange(
      lines.map((line, at) => (at === index ? { ...line, ...change } : line)),
    );
  }

  return (
    <div className="flex flex-col gap-4">
      <ul className="flex flex-col gap-4">
        {lines.map((line, index) => (
          <li
            // Lines have no id; index keys are safe because every field is controlled by `lines`.
            key={index}
            className="grid grid-cols-[1fr_1fr_auto] items-start gap-3"
          >
            <Select
              label={`Power, line ${index + 1}`}
              value={line.power}
              onChange={(event) =>
                changeLine(index, { power: event.target.value })
              }
              error={errors[index]?.power}
            >
              <option value="">Choose</option>
              {powers.map((power) => {
                const detail = describePower?.(power);
                return (
                  <option key={power} value={String(power)}>
                    {formatLensPower(power)}
                    {detail ? ` (${detail})` : ""}
                  </option>
                );
              })}
            </Select>
            <Input
              label={`Pairs, line ${index + 1}`}
              inputMode="numeric"
              value={line.quantity}
              onChange={(event) =>
                changeLine(index, { quantity: event.target.value })
              }
              error={errors[index]?.quantity}
            />
            {lines.length > 1 ? (
              <button
                type="button"
                onClick={() =>
                  onChange(
                    lines.filter((_, at) => at !== index),
                    index,
                  )
                }
                className="mt-7 flex size-12 items-center justify-center rounded-pill text-ink-muted hover:bg-surface-hover"
              >
                <Trash2 aria-hidden="true" className="size-5" />
                <span className="sr-only">Remove line {index + 1}</span>
              </button>
            ) : (
              <span className="size-12" />
            )}
          </li>
        ))}
      </ul>
      {lines.length < powers.length && (
        <Button
          variant="tinted"
          icon={<Plus className="size-5" />}
          onClick={() => onChange([...lines, EMPTY_LINE])}
        >
          Add another power
        </Button>
      )}
    </div>
  );
}
