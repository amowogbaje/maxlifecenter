import React, { useEffect, useRef, useState } from "react";
import { Search, Loader2, ArrowRight } from "lucide-react";
import { searchPosts } from "@/lib/wp-api"; // keep your API wrapper
import { useNavigate } from "react-router-dom"; // swap to `next/link` if using Next

type BlogPostType = {
  id: number;
  slug: string;
  title: string;
};

type BlogSearchProps = {
  placeholder?: string;
  minChars?: number;
  debounceMs?: number;
};

const BlogSearch: React.FC<BlogSearchProps> = ({
  placeholder = "Search for diabetes, nutrition, heart health...",
  minChars = 3,
  debounceMs = 400,
}) => {
  const [query, setQuery] = useState("");
  const [results, setResults] = useState<BlogPostType[]>([]);
  const [isLoading, setIsLoading] = useState(false);
  const [isOpen, setIsOpen] = useState(false);
  const [error, setError] = useState<string | null>(null);
  const [highlight, setHighlight] = useState<number>(-1);

  const containerRef = useRef<HTMLDivElement | null>(null);
  const inputRef = useRef<HTMLInputElement | null>(null);
  const listboxId = useRef(`blog-search-listbox-${Math.random().toString(36).slice(2)}`).current;

  // Abort controller & debounce timer refs
  const abortControllerRef = useRef<AbortController | null>(null);
  const debounceTimerRef = useRef<number | null>(null);

  const navigate = useNavigate();

  // Close dropdown when clicking outside
  useEffect(() => {
    function handleClickOutside(e: MouseEvent) {
      if (containerRef.current && !containerRef.current.contains(e.target as Node)) {
        setIsOpen(false);
        setHighlight(-1);
      }
    }
    document.addEventListener("mousedown", handleClickOutside);
    return () => document.removeEventListener("mousedown", handleClickOutside);
  }, []);

  // Debounced search with cancellation and race-safety
  useEffect(() => {
    // clear previous timer
    if (debounceTimerRef.current) {
      window.clearTimeout(debounceTimerRef.current);
    }

    if (query.trim().length < minChars) {
      // cancel any inflight fetch
      if (abortControllerRef.current) abortControllerRef.current.abort();
      setResults([]);
      setIsOpen(false);
      setIsLoading(false);
      setError(null);
      setHighlight(-1);
      return;
    }

    debounceTimerRef.current = window.setTimeout(async () => {
      // cancel previous request
      if (abortControllerRef.current) {
        abortControllerRef.current.abort();
      }
      const controller = new AbortController();
      abortControllerRef.current = controller;

      setIsLoading(true);
      setError(null);

      try {
        // Pass signal if your searchPosts supports it, otherwise ignore
        const data = (await searchPosts(query, { signal: controller.signal })) as BlogPostType[];
        setResults(Array.isArray(data) ? data : []);
        setIsOpen(true);
        setHighlight(-1);
      } catch (err: unknown) {
        if (err instanceof Error && err.name === "AbortError") {
          // expected on cancellation - silently ignore
        } else {
          console.error("Search error:", err);
          setError("Failed to load results.");
          setResults([]);
          setIsOpen(true);
        }
      } finally {
        setIsLoading(false);
      }
    }, debounceMs);

    return () => {
      if (debounceTimerRef.current) {
        window.clearTimeout(debounceTimerRef.current);
      }
    };
  }, [query, minChars, debounceMs]);

  // Keyboard navigation
  const onInputKeyDown = (e: React.KeyboardEvent<HTMLInputElement>) => {
    if (!isOpen) {
      if (e.key === "ArrowDown" && results.length > 0) {
        setIsOpen(true);
        setHighlight(0);
      }
      return;
    }

    if (e.key === "ArrowDown") {
      e.preventDefault();
      setHighlight((h) => (h < results.length - 1 ? h + 1 : 0));
    } else if (e.key === "ArrowUp") {
      e.preventDefault();
      setHighlight((h) => (h > 0 ? h - 1 : results.length - 1));
    } else if (e.key === "Enter") {
      e.preventDefault();
      const item = results[highlight] ?? results[0];
      if (item) {
        // prefer client navigation for SPA
        navigate(`/blogs/${item.slug}`);
        setIsOpen(false);
      }
    } else if (e.key === "Escape") {
      setIsOpen(false);
      setHighlight(-1);
      inputRef.current?.blur();
    }
  };

  return (
    <div className="max-w-2xl mx-auto relative z-50" ref={containerRef}>
      <div className="relative">
        <div className="absolute inset-y-0 left-0 pl-6 flex items-center pointer-events-none">
          {isLoading ? (
            <Loader2 className="animate-spin" size={20} />
          ) : (
            <Search size={20} className="text-slate-400" />
          )}
        </div>

        <input
          ref={inputRef}
          type="search"
          role="combobox"
          aria-expanded={isOpen}
          aria-controls={listboxId}
          aria-autocomplete="list"
          aria-activedescendant={highlight >= 0 ? `search-item-${results[highlight].id}` : undefined}
          value={query}
          onChange={(e) => setQuery(e.target.value)}
          onFocus={() => {
            if (results.length > 0) setIsOpen(true);
          }}
          onKeyDown={onInputKeyDown}
          placeholder={placeholder}
          className="w-full pl-14 pr-6 py-5 bg-white border border-slate-200 rounded-2xl shadow-xl focus:outline-none focus:ring-2 focus:ring-blue-500 transition text-lg"
        />
      </div>

      {/* Dropdown Results */}
      {isOpen && (
        <div
          id={listboxId}
          role="listbox"
          className="absolute top-full left-0 right-0 mt-2 bg-white border border-slate-100 rounded-2xl shadow-2xl overflow-hidden animate-in fade-in slide-in-from-top-2 duration-200"
        >
          {isLoading && results.length === 0 ? (
            <div className="p-6 text-center">Searching…</div>
          ) : error ? (
            <div className="p-6 text-center text-red-600">{error}</div>
          ) : results.length > 0 ? (
            <div className="py-2">
              <div className="px-4 py-2 text-xs font-bold text-slate-400 uppercase tracking-widest bg-slate-50">
                Suggested Articles
              </div>

              {results.map((post, idx) => {
                const isActive = idx === highlight;
                return (
                  <div
                    id={`search-item-${post.id}`}
                    key={post.id}
                    role="option"
                    aria-selected={isActive}
                    className={`flex items-center justify-between px-6 py-4 hover:bg-blue-50 cursor-pointer ${
                      isActive ? "bg-blue-50" : ""
                    }`}
                    onMouseEnter={() => setHighlight(idx)}
                    onMouseLeave={() => setHighlight(-1)}
                    onClick={() => {
                      navigate(`/blogs/${post.slug}`);
                      setIsOpen(false);
                    }}
                  >
                    <span
                      className={`text-slate-700 font-medium ${isActive ? "text-blue-700" : ""}`}>
                      {post.title}
                    </span>
                    <ArrowRight size={16} className={`text-slate-300 ${isActive ? "text-blue-500" : ""}`} />
                  </div>
                );
              })}
            </div>
          ) : (
            <div className="p-8 text-center text-slate-500">No reliable articles found for “{query}”</div>
          )}
        </div>
      )}
    </div>
  );
};

export default BlogSearch;
