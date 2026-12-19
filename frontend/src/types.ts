export interface Category {
  id: number;
  title: string;
  /** alias of `title`, provided by the API */
  name: string;
  slug: string;
  description?: string | null;
}

export interface Post {
  id: number;
  title: string;
  slug: string;
  excerpt: string;
  body_html: string;
  image: string | null;
  featured: boolean;
  created_at: string;
  categories?: Category[];
}
