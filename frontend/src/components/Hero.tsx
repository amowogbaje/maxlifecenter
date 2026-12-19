import React from "react";

const Hero: React.FC = () => {
  return (
    <section className="py-16 px-8 bg-gray-100">
      <div className="max-w-screen-xl mx-auto flex flex-col-reverse md:flex-row items-center gap-12">
        
        {/* Content */}
        <div className="flex-1 text-left">
          <h1 className="text-4xl md:text-5xl font-bold text-gray-800 mb-2 font-merriweather">
            Welcome to MaxLife Health and Wellness
          </h1>

          <h2 className="text-2xl md:text-3xl text-blue-400 mb-6 font-normal font-merriweather">
            Your Partner for Healthy Living
          </h2>

          <div className="w-20 h-1 bg-blue-400 mb-6"></div>

          <p className="text-gray-600 leading-relaxed mb-6 font-montserrat">
            Discover comprehensive health information, weight management guidance,
            and wellness resources tailored to your needs. At MaxLife, we understand
            that living healthy isn't always easy.
          </p>

          <p className="text-gray-600 leading-relaxed mb-6 font-montserrat">
            Explore our valuable resources and learn about the various ways we can
            work with you toward optimal health and wellbeing.
          </p>

          <div className="flex flex-wrap gap-4 mt-8">
            <button className="px-6 py-3 bg-blue-400 text-white rounded-md font-semibold hover:bg-blue-700 transition font-montserrat">
              Explore Our Services
            </button>

            <button className="px-6 py-3 border-2 border-blue-400 text-blue-400 rounded-md font-semibold hover:bg-blue-100 transition font-montserrat">
              Contact Us
            </button>
          </div>
        </div>

        {/* Image */}
        <div className="flex-1 flex justify-center">
          <img
            src="/assets/images/heroImg.png"
            alt="Healthy lifestyle representation"
            className="w-full max-w-lg rounded-lg shadow-xl object-cover mb-8 md:mb-0"
          />
        </div>

      </div>
    </section>
  );
};

export default Hero;
