/** @type {import('tailwindcss').Config} */
export default {
  content: [
    './index.html',
    './src/**/*.{vue,js,ts}',
  ],
  theme: {
    extend: {
      fontFamily: {
        sans: ['Inter', 'ui-sans-serif', 'system-ui', '-apple-system', 'sans-serif'],
      },
      colors: {
        navy: {
          DEFAULT: '#14243A',
          light: '#1E3352',
          dark: '#0E1A2B',
        },
        brand: {
          DEFAULT: '#2563EB',
          dark: '#1D4ED8',
          light: '#EFF6FF',
        },
        teal: {
          DEFAULT: '#0D9488',
          dark: '#0F766E',
          light: '#F0FDFA',
        },
        canvas: '#F5F7FB',
        ink: '#1E293B',
      },
    },
  },
  plugins: [],
};
