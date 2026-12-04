import { describe, expect, it } from "vitest";
import {
  OFFLINE_SESSION_DAYS,
  readSavedSession,
  withinOfflineGrace,
} from "./offlineSession";

const HOUR_S = 3600;
const DAY_MS = 24 * 3600 * 1000;
const now = Date.UTC(2026, 11, 10, 12);

/** A session last refreshed `daysAgo` before `now`, with a 1-hour access token. */
function refreshed(daysAgo: number) {
  const refreshedAtS = Math.floor((now - daysAgo * DAY_MS) / 1000);
  return { expires_in: HOUR_S, expires_at: refreshedAtS + HOUR_S };
}

describe("withinOfflineGrace (#84, D-03)", () => {
  it.each([0, 1, 6.9])("keeps a session refreshed %s days ago", (days) => {
    expect(withinOfflineGrace(refreshed(days), now)).toBe(true);
  });

  it(`ends after ${OFFLINE_SESSION_DAYS} days without a refresh`, () => {
    expect(withinOfflineGrace(refreshed(OFFLINE_SESSION_DAYS), now)).toBe(
      false,
    );
    expect(withinOfflineGrace(refreshed(30), now)).toBe(false);
  });

  it("refuses a session without expiry fields", () => {
    expect(withinOfflineGrace({ expires_in: HOUR_S }, now)).toBe(false);
  });
});

describe("readSavedSession (#84)", () => {
  const storage = (value: string | null) => ({ getItem: () => value });
  const session = {
    access_token: "a",
    refresh_token: "r",
    user: { id: "u1" },
    expires_at: 1,
    expires_in: HOUR_S,
  };

  it("reads a saved session", () => {
    expect(readSavedSession(storage(JSON.stringify(session)), "k")).toEqual(
      session,
    );
  });

  it.each([
    [null, "nothing saved"],
    ["not json", "broken data"],
    [JSON.stringify({ access_token: "a" }), "not a full session"],
  ])("returns null for %s (%s)", (value, reason) => {
    expect(readSavedSession(storage(value), "k"), reason).toBeNull();
  });
});
