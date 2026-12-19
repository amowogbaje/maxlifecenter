import { isRouteErrorResponse, useRouteError } from "react-router-dom";
import NotFound from "@/pages/NotFound";

/** Router-level error boundary: 404 responses get the 404 page, everything else a friendly error. */
export default function RouteError() {
  const error = useRouteError();

  if (isRouteErrorResponse(error) && error.status === 404) {
    return <NotFound />;
  }

  console.error(error);

  return (
    <section className="flex min-h-[60vh] items-center justify-center bg-gray-100 px-6 py-24 text-center">
      <div className="max-w-xl">
        <h1 className="font-merriweather text-3xl font-bold text-gray-800">Something went wrong</h1>
        <div className="mx-auto mt-4 h-1 w-20 bg-blue-400" />
        <p className="mt-6 leading-relaxed text-gray-600">
          An unexpected error occurred. Please try again — if it keeps happening, come back a little later.
        </p>
        <div className="mt-10 flex flex-wrap justify-center gap-4">
          <button
            onClick={() => window.location.reload()}
            className="rounded-md bg-blue-400 px-6 py-3 font-semibold text-white transition hover:bg-blue-700"
          >
            Reload page
          </button>
          <a
            href="/"
            className="rounded-md border-2 border-blue-400 px-6 py-3 font-semibold text-blue-400 transition hover:bg-blue-100"
          >
            Back to Home
          </a>
        </div>
      </div>
    </section>
  );
}
