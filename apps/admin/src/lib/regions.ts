/** Regions (#94, A-01): the shape the API returns and the form's rules, kept testable. */

/** RegionResource (docs/api.md > Regions). */
export type Region = { id: number; name: string; description: string | null };

export type RegionErrors = { name?: string; description?: string };

/** Same limits as the server (StoreRegionRequest, UpdateRegionRequest). */
const MAX_NAME = 120;
const MAX_DESCRIPTION = 1000;

/** Checks the fields before anything is sent. Empty when both are fine. */
export function validateRegion(
  name: string,
  description: string,
): RegionErrors {
  const errors: RegionErrors = {};
  if (!name.trim()) errors.name = "Enter the region's name";
  else if (name.trim().length > MAX_NAME)
    errors.name = "Use 120 characters or fewer";
  if (description.trim().length > MAX_DESCRIPTION) {
    errors.description = "Use 1,000 characters or fewer";
  }
  return errors;
}

/** Body for POST and PATCH /api/admin/regions. A blank description is sent as null (cleared). */
export function regionBody(name: string, description: string) {
  return { name: name.trim(), description: description.trim() || null };
}

/** The server's 422 field errors, e.g. "The name has already been taken." */
export function serverRegionErrors(
  details: Record<string, string[]> | null,
): RegionErrors {
  return { name: details?.name?.[0], description: details?.description?.[0] };
}
