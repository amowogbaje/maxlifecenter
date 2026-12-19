import { Link } from "react-router-dom";
import { PLACEHOLDER_IMAGE } from "@/lib/config";
import type { Post } from "@/types";

export default function BlogHero({ hero }: { hero: Post | null | undefined }) {
  if (!hero) return null;

  return (
    <section className="relative overflow-hidden pt-32 pb-20 px-8">
      <div className="w-full max-w-[1280px] mx-auto">
        <div className="grid grid-cols-1 items-center gap-12 lg:grid-cols-2">
          {/* Text */}
          <div>
            <span className="bg-blue-50 text-blue-700 mb-5 inline-block rounded-full px-3 py-1 text-xs tracking-widest uppercase">
              Featured Story
            </span>

            <h2 className="mb-6 font-serif text-4xl md:text-5xl lg:text-6xl font-medium">{hero.title}</h2>

            <p className="text-gray-500 mb-8 max-w-lg text-lg leading-relaxed">{hero.excerpt}</p>

            <Link
              to={`/blogs/${hero.slug}`}
              className="group inline-flex items-center text-sm font-medium tracking-wider uppercase"
            >
              Read Article
              <span className="ml-2 transition-transform group-hover:translate-x-1">→</span>
            </Link>
          </div>

          {/* Image */}
          <div className="relative overflow-hidden rounded-lg">
            <img
              src={hero.image ?? PLACEHOLDER_IMAGE}
              alt={hero.title}
              className="h-[500px] w-full object-cover hover:scale-105 duration-700"
            />
          </div>
        </div>
      </div>
    </section>
  );
}
