import { Link, useSearchParams } from "react-router-dom";
import { Helmet } from "@vuer-ai/react-helmet-async";
import { SITE_NAME } from "@/lib/config";

const MESSAGES: Record<string, { title: string; text: string }> = {
  ok: { title: "You're subscribed!", text: "Thank you for confirming your email. You'll now receive our health tips and updates." },
  unsubscribed: { title: "You've been unsubscribed", text: "You will no longer receive emails from this list." },
  invalid: { title: "Link expired", text: "This confirmation link is invalid or has expired. Please subscribe again from the form on our website." },
  error: { title: "Something went wrong", text: "We couldn't complete your request. Please try again later." },
};

/** Landing page for the links in subscription e-mails (the API redirects here). */
export default function SubscriptionConfirmed() {
  const [params] = useSearchParams();
  const { title, text } = MESSAGES[params.get("status") ?? ""] ?? MESSAGES.error;

  return (
    <>
      <Helmet>
        <title>{`${title} | ${SITE_NAME}`}</title>
        <meta name="robots" content="noindex" />
      </Helmet>

      <section className="flex min-h-[60vh] items-center justify-center bg-gray-100 px-6 py-24 text-center">
        <div className="max-w-xl">
          <h1 className="font-merriweather text-3xl font-bold text-gray-800">{title}</h1>
          <div className="mx-auto mt-4 h-1 w-20 bg-blue-400" />
          <p className="mt-6 leading-relaxed text-gray-600">{text}</p>
          <Link
            to="/"
            className="mt-10 inline-block rounded-md bg-blue-400 px-6 py-3 font-semibold text-white transition hover:bg-blue-700"
          >
            Back to Home
          </Link>
        </div>
      </section>
    </>
  );
}
