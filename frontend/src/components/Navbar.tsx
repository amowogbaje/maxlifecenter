// src/components/Navbar.tsx
import React, { useState, useRef } from "react";
import { ChevronDownIcon, XMarkIcon, Bars3Icon } from "@heroicons/react/24/solid";
import { menuData } from "@/data/menuData";
import SmartLink from "@/components/SmartLink";

// Define MenuItem type
export type MenuItem = {
  name: string;
  link?: string;
  submenu?: { name: string; link: string }[];
};

const Navbar: React.FC = () => {
  const [mobileMenuOpen, setMobileMenuOpen] = useState(false);
  const [openDropdownsMobile, setOpenDropdownsMobile] = useState<Record<string, boolean>>({});
  const [openDropdownsDesktop, setOpenDropdownsDesktop] = useState<Record<string, boolean>>({});
  const timeoutRefs = useRef<Record<string, ReturnType<typeof setTimeout>>>({});

  // Toggle mobile submenu
  const toggleMobileDropdown = (name: string) => {
    setOpenDropdownsMobile(prev => ({ ...prev, [name]: !prev[name] }));
  };

  // Desktop hover handlers
  const openDropdown = (name: string) => {
    clearTimeout(timeoutRefs.current[name]);
    setOpenDropdownsDesktop(prev => ({ ...prev, [name]: true }));
  };

  const closeDropdown = (name: string) => {
    timeoutRefs.current[name] = setTimeout(() => {
      setOpenDropdownsDesktop(prev => ({ ...prev, [name]: false }));
    }, 200);
  };

  return (
    <header className="relative z-50 border-b border-blue-700 bg-blue-900 font-montserrat">
      <div className="max-w-screen-xl mx-auto px-4 py-3 flex items-center justify-between">
        {/* Logo */}
        <SmartLink href="/" className="text-4xl sm:text-3xl text-white font-sacramento">
          <span className="text-cyan-400 ">Max</span>Life.org
        </SmartLink>

        {/* Desktop Menu */}
        <nav className="hidden lg:flex gap-x-10 items-center">
          {menuData.map((menu: MenuItem) =>
            menu.submenu ? (
              <div
                key={menu.name}
                className="relative"
                onMouseEnter={() => openDropdown(menu.name)}
                onMouseLeave={() => closeDropdown(menu.name)}
              >
                <button
                  className="flex items-center text-white text-sm hover:text-blue-200"
                  aria-haspopup="true"
                  aria-expanded={!!openDropdownsDesktop[menu.name]}
                >
                  {menu.name}
                  <ChevronDownIcon
                    className={`w-4 h-4 ml-1 transition-transform ${
                      openDropdownsDesktop[menu.name] ? "rotate-180" : ""
                    }`}
                  />
                </button>

                {openDropdownsDesktop[menu.name] && (
                  <ul className="absolute left-0 top-full mt-2 min-w-[250px] bg-blue-900 rounded-md shadow-lg overflow-hidden z-50">
                    {menu.submenu.map(sub => (
                      <li key={sub.name}>
                        <SmartLink
                          href={sub.link}
                          className="block px-4 py-2 text-white text-sm hover:bg-blue-950 transition-colors"
                        >
                          {sub.name}
                        </SmartLink>
                      </li>
                    ))}
                  </ul>
                )}
              </div>
            ) : (
              <SmartLink
                key={menu.name}
                href={menu.link ?? "#"}
                className="text-white text-sm hover:text-blue-200"
              >
                {menu.name}
              </SmartLink>
            )
          )}
        </nav>

        {/* Mobile Menu Toggle */}
        <button
          className="lg:hidden text-white"
          aria-label={mobileMenuOpen ? "Close menu" : "Open menu"}
          onClick={() => setMobileMenuOpen(prev => !prev)}
        >
          {mobileMenuOpen ? <XMarkIcon className="w-6 h-6" /> : <Bars3Icon className="w-6 h-6" />}
        </button>
      </div>

      {/* Mobile Menu */}
      <div
        className={`lg:hidden fixed top-0 left-0 w-2/3 max-w-[300px] h-full bg-blue-900 p-6 z-50 transform transition-transform duration-300 ${
          mobileMenuOpen ? "translate-x-0" : "-translate-x-full"
        }`}
      >
        <ul className="space-y-4">
          {menuData.map((menu: MenuItem) =>
            menu.submenu ? (
              <li key={menu.name}>
                <button
                  className="w-full flex justify-between text-white text-sm"
                  aria-expanded={!!openDropdownsMobile[menu.name]}
                  aria-haspopup="true"
                  onClick={() => toggleMobileDropdown(menu.name)}
                >
                  {menu.name}
                  <ChevronDownIcon className="w-4 h-4" />
                </button>

                <ul
                  className={`pl-4 mt-2 space-y-2 overflow-hidden transition-all duration-300 ${
                    openDropdownsMobile[menu.name] ? "max-h-96" : "max-h-0"
                  }`}
                >
                  {menu.submenu.map(sub => (
                    <li key={sub.name}>
                      <SmartLink
                        href={sub.link}
                        className="block px-4 py-2 text-white text-sm hover:bg-blue-950"
                        onClick={() => setMobileMenuOpen(false)}
                      >
                        {sub.name}
                      </SmartLink>
                    </li>
                  ))}
                </ul>
              </li>
            ) : (
              <li key={menu.name}>
                <SmartLink
                  href={menu.link ?? "#"}
                  className="block text-white text-sm"
                  onClick={() => setMobileMenuOpen(false)}
                >
                  {menu.name}
                </SmartLink>
              </li>
            )
          )}
        </ul>
      </div>
    </header>
  );
};

export default Navbar;
