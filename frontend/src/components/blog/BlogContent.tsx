import React from "react";

interface BlogContentProps {
  content: string;
}

export const BlogContent: React.FC<BlogContentProps> = ({ content }) => (
  <article className="prose prose-lg max-w-none">
          {content && (
            <div
              dangerouslySetInnerHTML={{ __html: content }}
            />
          )}
        </article>
);
