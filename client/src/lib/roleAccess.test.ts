import { beforeEach, describe, expect, it, vi } from "vitest";
import { ApiError } from "./api";

const auth = vi.hoisted(() => ({
  getSession: vi.fn(),
  getUser: vi.fn(),
}));
vi.mock("./auth", () => auth);

const { checkRoleAccess } = await import("./roleAccess");

const admin = { id: "a", full_name: "Abena", role: "admin", status: "active" };
const distributor = { ...admin, id: "d", role: "distributor" };
const apiError = (code: ApiError["code"]) =>
  new ApiError({ status: 403, code, message: "No", requestId: "r" });

beforeEach(() => {
  vi.resetAllMocks();
  auth.getSession.mockResolvedValue({ access_token: "t" });
});

describe("checkRoleAccess (#86)", () => {
  it("lets an active admin in", async () => {
    auth.getUser.mockResolvedValue(admin);
    expect(await checkRoleAccess("admin")).toEqual({
      status: "allowed",
      user: admin,
    });
  });

  it("sends a signed-out person to sign-in without calling the API", async () => {
    auth.getSession.mockResolvedValue(null);
    expect(await checkRoleAccess("admin")).toEqual({ status: "signed_out" });
    expect(auth.getUser).not.toHaveBeenCalled();
  });

  it("refuses a distributor on admin pages", async () => {
    auth.getUser.mockResolvedValue(distributor);
    expect(await checkRoleAccess("admin")).toMatchObject({
      status: "wrong_role",
      user: { role: "distributor" },
    });
  });

  it("treats a 403 from /api/me as a deactivated account", async () => {
    auth.getUser.mockRejectedValue(apiError("forbidden"));
    expect(await checkRoleAccess("admin")).toEqual({ status: "deactivated" });
  });

  it("treats an expired or invalid token (401) as signed out", async () => {
    auth.getUser.mockRejectedValue(apiError("unauthenticated"));
    expect(await checkRoleAccess("admin")).toEqual({ status: "signed_out" });
  });

  it("reports offline when the server cannot be reached", async () => {
    auth.getUser.mockRejectedValue(apiError("network_error"));
    expect(await checkRoleAccess("admin")).toEqual({ status: "offline" });

    auth.getUser.mockRejectedValue(apiError("timeout"));
    expect(await checkRoleAccess("admin")).toEqual({ status: "offline" });
  });

  it("reports any other failure as an error", async () => {
    auth.getUser.mockRejectedValue(apiError("server_error"));
    expect(await checkRoleAccess("admin")).toEqual({ status: "error" });
  });
});
