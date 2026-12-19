import { StrictMode } from "react";
import { createRoot } from "react-dom/client";
import "./index.css";
import "@fontsource/montserrat/index.css";
import "@fontsource/sacramento/index.css";
import "@fontsource/merriweather/index.css";
import { RouterProvider } from "react-router-dom";
import { HelmetProvider } from "@vuer-ai/react-helmet-async";
import { router } from "./routes";
import ChatScript from "./components/ChatScript";

createRoot(document.getElementById("root")!).render(
  <StrictMode>
    <HelmetProvider>
      <RouterProvider router={router} />
      <ChatScript />
    </HelmetProvider>
  </StrictMode>
);
