import { useEffect, useState } from "react";
import { useParams } from "react-router-dom";
import { Helmet } from "@vuer-ai/react-helmet-async";

import {
  getPost,
  getCategoryBySlug,
  getPostsByCategorySlug,
  getRelatedPostsById,
} from "@/lib/wp-api";
import { PLACEHOLDER_IMAGE, SITE_NAME, SITE_URL } from "@/lib/config";
import type { Category, Post } from "@/types";

import BlogGrid from "@/components/blog/BlogGrid";
import BlogHero from "@/components/blog/BlogHero";
import { BlogDetailHero } from "@/components/blog/BlogDetailHero";
import { BlogContent } from "@/components/blog/BlogContent";
import { RelatedPosts } from "@/components/blog/RelatedPosts";
import NotFound from "@/pages/NotFound";

type Result =
  | { slug: string; kind: "category"; category: Category; posts: Post[]; featured: Post | null }
  | { slug: string; kind: "post"; post: Post; related: Post[] }
  | { slug: string; kind: "not-found" }
  | { slug: string; kind: "error"; message: string };

/**
 * /blogs/:slug is either a category (the menu links to categories) or a post.
 * Unknown slugs render the 404 page in place (URL is kept).
 */
export default function BlogDetails() {
  const { slug = "" } = useParams<{ slug: string }>();
  const [result, setResult] = useState<Result | null>(null);

  useEffect(() => {
    let active = true;

    async function load() {
      try {
        // Ask for both at once; slugs are unique across categories/posts in practice.
        const [category, post] = await Promise.all([getCategoryBySlug(slug), getPost(slug)]);
        if (!active) return;

        if (category) {
          const [posts, featuredPosts] = await Promise.all([
            getPostsByCategorySlug(slug),
            getPostsByCategorySlug(slug, 1, true),
          ]);
          if (active) {
            setResult({ slug, kind: "category", category, posts, featured: featuredPosts[0] ?? null });
          }
          return;
        }

        if (post) {
          const related = await getRelatedPostsById(post.id);
          if (active) setResult({ slug, kind: "post", post, related });
          return;
        }

        setResult({ slug, kind: "not-found" });
      } catch (err) {
        console.error(err);
        if (active) {
          setResult({ slug, kind: "error", message: err instanceof Error ? err.message : "Unexpected error" });
        }
      }
    }

    load();

    return () => {
      active = false;
    };
  }, [slug]);

  // Still showing a result for a previous slug (or none yet) => loading.
  if (!result || result.slug !== slug) {
    return <div className="py-24 text-center text-gray-500">Loading…</div>;
  }

  if (result.kind === "not-found") {
    return (
      <NotFound
        title="Article not found"
        message="We couldn't find the article or category you were looking for. It may have been unpublished or the link may be incorrect."
      />
    );
  }

  if (result.kind === "error") {
    return (
      <div className="py-24 text-center">
        <p className="text-red-600">We couldn't load this page right now. Please try again in a moment.</p>
      </div>
    );
  }

  const canonical = `${SITE_URL}/blogs/${slug}`;

  // --- CATEGORY VIEW ---
  if (result.kind === "category") {
    const { category, posts, featured } = result;
    const metaTitle = `${category.name} | ${SITE_NAME}`;
    const metaDesc = `Explore articles under the ${category.name} category.`;
    const rest = posts.filter((p) => p.id !== featured?.id);

    return (
      <>
        <Helmet>
          <title>{metaTitle}</title>
          <meta name="description" content={metaDesc} />
          <link rel="canonical" href={canonical} />
          <script type="application/ld+json">
            {JSON.stringify({
              "@context": "https://schema.org",
              "@type": "CollectionPage",
              name: metaTitle,
              description: metaDesc,
              url: canonical,
            })}
          </script>
        </Helmet>

        <div className="max-w-[1280px] mx-auto px-8 py-24">
          <h1 className="font-serif text-4xl font-medium mb-12 capitalize">{category.name}</h1>

          {featured && <BlogHero hero={featured} />}

          {posts.length > 0 ? (
            <BlogGrid posts={rest.length > 0 ? rest : posts} />
          ) : (
            <p className="text-gray-500">No posts found in this category yet.</p>
          )}
        </div>
      </>
    );
  }

  // --- POST VIEW ---
  const { post, related } = result;
  const image = post.image ?? PLACEHOLDER_IMAGE;
  const description = post.excerpt || `Read this article on ${SITE_NAME}.`;

  return (
    <>
      <Helmet>
        <title>{`${post.title} | ${SITE_NAME}`}</title>
        <meta name="description" content={description} />
        <link rel="canonical" href={canonical} />
        <script type="application/ld+json">
          {JSON.stringify({
            "@context": "https://schema.org",
            "@type": "Article",
            headline: post.title,
            image: [image],
            datePublished: post.created_at,
            description,
            url: canonical,
          })}
        </script>
      </Helmet>

      <div className="w-full px-6 py-24">
        <section className="max-w-4xl mx-auto">
          <BlogDetailHero title={post.title} date={post.created_at} featuredImage={image} />
          <BlogContent content={post.body_html} />
        </section>

        {related.length > 0 && (
          <section className="mt-32 mx-6">
            <RelatedPosts posts={related.filter((p) => p.id !== post.id)} />
          </section>
        )}
      </div>
    </>
  );
}
