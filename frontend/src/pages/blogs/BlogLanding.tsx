import { Helmet } from "@vuer-ai/react-helmet-async";
import { useEffect, useState } from "react";

import { getFeaturedPosts, getPosts } from "@/lib/wp-api";
import { SITE_NAME, SITE_URL } from "@/lib/config";
import type { Post } from "@/types";
import BlogHero from "@/components/blog/BlogHero";
import BlogGrid from "@/components/blog/BlogGrid";

export default function BlogLanding() {
  const [data, setData] = useState<{ featured: Post | null; posts: Post[] } | null>(null);

  useEffect(() => {
    let active = true;

    Promise.all([getFeaturedPosts(1), getPosts()]).then(([featuredPosts, allPosts]) => {
      if (active) setData({ featured: featuredPosts[0] ?? null, posts: allPosts });
    });

    return () => {
      active = false;
    };
  }, []);

  const description = "Read the latest insights and articles on health and lifestyle.";
  const posts = data ? data.posts.filter((p) => p.id !== data.featured?.id) : [];

  return (
    <>
      <Helmet>
        <title>{`Blog | ${SITE_NAME}`}</title>
        <meta name="description" content={description} />
        <link rel="canonical" href={`${SITE_URL}/blogs`} />
        <script type="application/ld+json">
          {JSON.stringify({
            "@context": "https://schema.org",
            "@type": "CollectionPage",
            name: `Blog | ${SITE_NAME}`,
            description,
            url: `${SITE_URL}/blogs`,
          })}
        </script>
      </Helmet>

      <div>
        {data?.featured && <BlogHero hero={data.featured} />}

        <section className="bg-gray-50 py-20 px-8">
          <div className="w-full max-w-[1280px] mx-auto">
            <div className="mb-12">
              <h2 className="mb-2 font-serif text-3xl font-medium">Latest Articles</h2>
              <p className="text-gray-500 max-w-xl">
                Practical insights and stories to help you live a healthier life.
              </p>
            </div>

            {!data ? (
              <p className="text-center text-gray-500">Loading…</p>
            ) : posts.length > 0 || data.featured ? (
              <BlogGrid posts={posts} />
            ) : (
              <p className="text-center text-gray-500">No articles published yet — check back soon.</p>
            )}
          </div>
        </section>
      </div>
    </>
  );
}
