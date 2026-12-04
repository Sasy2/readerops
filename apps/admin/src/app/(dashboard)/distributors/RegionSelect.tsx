import type { Ref } from "react";
import { Select } from "@readerops/ui/Select";
import type { Region } from "@/lib/regions";

/** The region picker for registering and moving a distributor (A-01, A-07). */
export function RegionSelect({
  ref,
  regions,
  value,
  onChange,
  error,
}: {
  ref?: Ref<HTMLSelectElement>;
  regions: Region[];
  value: string;
  onChange: (regionId: string) => void;
  error?: string;
}) {
  return (
    <Select
      ref={ref}
      label="Region"
      value={value}
      onChange={(event) => onChange(event.target.value)}
      error={error}
    >
      <option value="">Choose a region</option>
      {regions.map((region) => (
        <option key={region.id} value={String(region.id)}>
          {region.name}
        </option>
      ))}
    </Select>
  );
}
