import { Outlet, ScrollRestoration, useLocation } from "react-router-dom";
import { Helmet } from "@vuer-ai/react-helmet-async";
import Navbar from "@/components/Navbar";
import Footer from "@/components/Footer";
import { SITE_NAME, SITE_URL } from "@/lib/config";

export default function MainLayout() {
  const { pathname } = useLocation();

  return (
    <>
      {/* Defaults for every page; individual pages override these with their own <Helmet>. */}
      <Helmet>
        <html lang="en" />
        <title>{`${SITE_NAME} Health and Wellness`}</title>
        <meta
          name="description"
          content="Helping you live your best life with personalized health insights."
        />
        <link rel="canonical" href={`${SITE_URL}${pathname === "/" ? "" : pathname}`} />
      </Helmet>

      <div className="antialiased font-montserrat min-h-screen flex flex-col">
        <Navbar />

        <main className="flex-1">
          <Outlet />
        </main>

        <Footer />
      </div>

      <ScrollRestoration />
    </>
  );
}
