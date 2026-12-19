import type { AnchorHTMLAttributes } from "react";
import { Link } from "react-router-dom";

type SmartLinkProps = Omit<AnchorHTMLAttributes<HTMLAnchorElement>, "href"> & { href: string };

/** Client-side navigation for internal paths ("/..."), plain <a> for anything else ("#", mailto:, https://...). */
export default function SmartLink({ href, children, ...rest }: SmartLinkProps) {
  if (href.startsWith("/") && !href.startsWith("//")) {
    return (
      <Link to={href} {...rest}>
        {children}
      </Link>
    );
  }

  return (
    <a href={href} {...rest}>
      {children}
    </a>
  );
}
