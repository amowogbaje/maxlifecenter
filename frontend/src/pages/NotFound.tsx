import { Link } from "react-router-dom";
import { Helmet } from "@vuer-ai/react-helmet-async";
import { SITE_NAME } from "@/lib/config";

type NotFoundProps = {
  title?: string;
  message?: string;
};

export default function NotFound({
  title = "Page not found",
  message = "Sorry, we couldn't find the page you were looking for. It may have been moved or deleted, or the link may be mistyped.",
}: NotFoundProps) {
  return (
    <>
      <Helmet>
        <title>{`${title} | ${SITE_NAME}`}</title>
        <meta name="robots" content="noindex, nofollow" />
      </Helmet>

      <section className="flex min-h-[60vh] items-center justify-center bg-gray-100 px-6 py-24 text-center">
        <div className="max-w-xl">
          <p className="font-merriweather text-8xl font-bold tracking-tight text-blue-900 md:text-9xl">
            4<span className="text-cyan-400">0</span>4
          </p>

          <h1 className="mt-6 font-merriweather text-2xl font-bold text-gray-800 md:text-3xl">{title}</h1>
          <div className="mx-auto mt-4 h-1 w-20 bg-blue-400" />
          <p className="mt-6 leading-relaxed text-gray-600">{message}</p>

          <div className="mt-10 flex flex-wrap justify-center gap-4">
            <Link
              to="/"
              className="rounded-md bg-blue-400 px-6 py-3 font-semibold text-white transition hover:bg-blue-700"
            >
              Back to Home
            </Link>
            <Link
              to="/blogs"
              className="rounded-md border-2 border-blue-400 px-6 py-3 font-semibold text-blue-400 transition hover:bg-blue-100"
            >
              Read our Blog
            </Link>
          </div>
        </div>
      </section>
    </>
  );
}
