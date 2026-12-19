export const SITE_NAME = "MaxLife";
export const SITE_URL = "https://maxlifecenter.org";
export const PLACEHOLDER_IMAGE = "/placeholder.svg";

/** Laravel API base URL incl. the /api prefix, without a trailing slash. */
export const API_BASE_URL = (import.meta.env?.VITE_API_BASE_URL ?? "").replace(/\/+$/, "");
