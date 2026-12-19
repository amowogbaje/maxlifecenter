import { API_BASE_URL } from "@/lib/config";
import type { Category, Post } from "@/types";

type SubscribePayload = {
  name: string;
  email: string;
};

export type SubscribeResult = { ok: boolean; message: string };

interface SearchPostsOptions {
  signal?: AbortSignal;
  limit?: number;
}

/**
 * GET helper. Resolves to `null` on 404 and throws on any other failure,
 * so callers can tell "does not exist" apart from "something broke".
 */
async function getJson<T>(path: string, signal?: AbortSignal): Promise<T | null> {
  if (!API_BASE_URL) {
    throw new Error("VITE_API_BASE_URL is not configured");
  }

  const res = await fetch(`${API_BASE_URL}${path}`, {
    headers: { Accept: "application/json" },
    signal,
  });

  if (res.status === 404) return null;
  if (!res.ok) throw new Error(`HTTP ${res.status}`);

  return (await res.json()) as T;
}

/** Same as getJson but swallows errors into a fallback (for non-critical lists). */
async function getListSafe<T>(path: string, signal?: AbortSignal): Promise<T[]> {
  try {
    return (await getJson<T[]>(path, signal)) ?? [];
  } catch (err) {
    if ((err as Error).name !== "AbortError") console.error(`GET ${path} failed:`, err);
    return [];
  }
}

// Latest posts
export function getPosts(limit = 9) {
  return getListSafe<Post>(`/blogs?limit=${limit}`);
}

// Search posts
export async function searchPosts(query: string, options?: SearchPostsOptions) {
  if (!query.trim()) return [];

  const params = new URLSearchParams({ query, limit: String(options?.limit ?? 10) });
  return getListSafe<Post>(`/blogs/search?${params}`, options?.signal);
}

// Single post by slug. null = not found; throws on server/network errors.
export function getPost(slug: string) {
  return getJson<Post>(`/blogs/${encodeURIComponent(slug)}`);
}

// Featured posts
export function getFeaturedPosts(limit = 5) {
  return getListSafe<Post>(`/blogs?featured=1&limit=${limit}`);
}

// Category by slug. null = not found; throws on server/network errors.
export function getCategoryBySlug(slug: string) {
  return getJson<Category>(`/categories/${encodeURIComponent(slug)}`);
}

// Posts in a category
export function getPostsByCategorySlug(slug: string, limit = 12, featuredOnly = false) {
  const params = new URLSearchParams({ category: slug, limit: String(limit) });
  if (featuredOnly) params.set("featured", "1");

  return getListSafe<Post>(`/blogs?${params}`);
}

// Related posts
export function getRelatedPostsById(postId: number, limit = 3) {
  return getListSafe<Post>(`/blogs/${postId}/related?limit=${limit}`);
}

export function getAllPostSlugs() {
  return getListSafe<string>("/blogs/slugs");
}

export function getAllCategorySlugs() {
  return getListSafe<string>("/categories/slugs");
}

// Newsletter subscription
export async function subscribe(
  id: string | number,
  payload: SubscribePayload
): Promise<SubscribeResult> {
  try {
    const res = await fetch(`${API_BASE_URL}/subscriptions/${id}/subscribe`, {
      method: "POST",
      headers: { "Content-Type": "application/json", Accept: "application/json" },
      body: JSON.stringify(payload),
    });

    const data = (await res.json().catch(() => ({}))) as {
      message?: string;
      errors?: Record<string, string[]>;
    };

    if (res.ok) {
      return { ok: true, message: data.message ?? "Subscribed successfully." };
    }

    // Laravel validation errors: { message, errors: { email: ["..."] } }
    const firstError = data.errors ? Object.values(data.errors)[0]?.[0] : undefined;
    return { ok: false, message: firstError ?? data.message ?? "Subscription failed. Please try again." };
  } catch (err) {
    console.error("Subscribe request error:", err);
    return { ok: false, message: "Could not reach the server. Please try again." };
  }
}
