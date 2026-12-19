import { createBrowserRouter } from "react-router-dom";
import MainLayout from "@/layouts/MainLayouts";
import Home from "@/pages/Home";
import BlogLanding from "@/pages/blogs/BlogLanding";
import BlogDetails from "@/pages/blogs/BlogDetails";
import ElderlyCarePage from "@/pages/services/ElderlyCarePage";
import HCMSPage from "@/pages/services/HCMSPage";
import HealthEducationPage from "@/pages/services/HealthEducationPage";
import HealthCoachingPage from "@/pages/services/HealthCoachingPage";
import HealthAssessmentPage from "@/pages/services/HealthAssessmentPage";
import SubscriptionConfirmed from "@/pages/SubscriptionConfirmed";
import NotFound from "@/pages/NotFound";
import RouteError from "@/pages/RouteError";

export const router = createBrowserRouter([
  {
    element: <MainLayout />,
    // Fallback if the layout itself fails to render.
    errorElement: <RouteError />,
    children: [
      {
        // Errors thrown by a page render inside the layout (navbar + footer stay).
        errorElement: <RouteError />,
        children: [
          { path: "/", element: <Home /> },
          { path: "/blogs", element: <BlogLanding /> },
          { path: "/blogs/:slug", element: <BlogDetails /> },

          { path: "/services/elderly-care", element: <ElderlyCarePage /> },
          { path: "/services/hcms", element: <HCMSPage /> },
          { path: "/services/health-education", element: <HealthEducationPage /> },
          { path: "/services/health-coaching", element: <HealthCoachingPage /> },
          { path: "/services/health-assessment", element: <HealthAssessmentPage /> },

          { path: "/subscription/confirmed", element: <SubscriptionConfirmed /> },

          // Catch-all: any other URL (also reachable as /404)
          { path: "*", element: <NotFound /> },
        ],
      },
    ],
  },
]);
