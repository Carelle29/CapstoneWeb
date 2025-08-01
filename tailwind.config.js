/** @type {import('tailwindcss').Config} */
module.exports = {
  content: ["./**/*.{html,js,php}"],
  theme: {
    extend: {
      colors: {
        primary: '#4CAF50',
        'primary-dark': '#45a049',
      },
      backdropBlur: {
        'custom': '20px',
      },
      fontSize: {
        'heading': '64px',
      },
    },
  },
  plugins: [],
} 