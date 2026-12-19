import BlogGrid from "./BlogGrid";
import type { Post } from "@/types";

interface RelatedPostsProps {
  posts: Post[];
  title?: string;
}

export const RelatedPosts = ({ posts, title = "Related Posts" }: RelatedPostsProps) => {
  if (!posts.length) return null;

  return (
    <section className="mt-16">
      <h2 className="font-serif text-3xl font-medium mb-6">{title}</h2>
      <BlogGrid posts={posts} />
    </section>
  );
};
