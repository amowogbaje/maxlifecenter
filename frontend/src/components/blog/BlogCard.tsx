import { Link } from "react-router-dom";
import { PLACEHOLDER_IMAGE } from "@/lib/config";
import type { Post } from "@/types";

export default function BlogCard({ post }: { post: Post }) {
  return (
    <article className="bg-white rounded-lg overflow-hidden transition-all hover:-translate-y-1 hover:shadow-lg">
      <Link to={`/blogs/${post.slug}`} className="block">
        <img
          src={post.image ?? PLACEHOLDER_IMAGE}
          alt={post.title}
          loading="lazy"
          className="h-64 w-full object-cover"
        />

        <div className="p-6">
          <h3 className="mb-3 font-serif text-xl font-medium">{post.title}</h3>

          <p className="text-gray-500 mb-4 text-lg">{post.excerpt}</p>

          <div className="text-blue-800 flex justify-start text-sm">
            <span>{new Date(post.created_at).toDateString()}</span>
          </div>
        </div>
      </Link>
    </article>
  );
}
