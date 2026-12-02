CompanyInfoAI – AI-Powered Company Intelligence System

An AI-powered web application that analyzes company websites and generates structured company intelligence reports using Artificial Intelligence.

CompanyInfoAI allows users to enter a company’s domain name and automatically retrieve meaningful business information, including company details, industry, products, services, website overview, SEO analysis, and social media presence.

The application uses the Groq API to generate AI-driven insights and MySQL to store and manage company information.

🚀 Features

* AI-Powered Company Analysis: Generate structured company reports by entering a website domain.
* Company Information Extraction: Retrieve company name, industry, location, contact information, and overview.
* Products & Services Analysis: Identify and organize company products and services.
* SEO Analysis: Analyze website SEO elements, including:
    * Meta title and description
    * Heading structure
    * Content quality
    * Internal linking
    * Image alt attributes
    * Technical SEO
    * Page speed
    * Schema information
    * Keywords
* Social Media Discovery: Identify official company social media profiles.
* Search History: Access previously analyzed companies.
* MySQL Database Integration: Store and update company information.
* Admin Panel: Manage and monitor company information.
* Structured AI Responses: Process AI-generated information in JSON format.

🛠️ Technology Stack

Technology	Purpose
PHP	Backend development
MySQL	Database management
HTML5	Application structure
CSS3	User interface and styling
JavaScript	Frontend interactions
Groq API	AI-powered analysis
Llama 3.1 8B Instant	AI language model
cURL	API communication
XAMPP	Local development environment

⚙️ How It Works

1. The user enters a company website domain.
2. The application validates and processes the domain.
3. Website information is collected and prepared for analysis.
4. The backend sends a structured prompt to the Groq API.
5. The AI generates company information in JSON format.
6. The application processes the AI response.
7. Company information is inserted into or updated in the MySQL database.
8. The saved company information is returned to the frontend.
9. The user views the generated company intelligence report.

📂 Project Structure

CompanyInfoAI/
│
├── admin/
│   └── Admin panel files
│
├── index.php
│   └── Main application interface
│
├── search.php
│   └── Company analysis and AI integration
│
├── company.php
│   └── Company information handling
│
├── history.php
│   └── Search history management
│
├── db.php
│   └── Database connection
│
├── config.php
│   └── API configuration
│
├── create_admin.php
│   └── Admin account setup
│
├── app.js
│   └── Frontend functionality
│
└── style.css
    └── Application styling

💻 Installation & Setup

Prerequisites

* PHP 8.0 or higher
* MySQL
* XAMPP or another PHP development environment
* Groq API account and API key

1. Clone the Repository

git clone https://github.com/harjass093-dev/CompanyInfoAI.git

2. Move the Project

Place the project folder inside your XAMPP htdocs directory.

3. Configure the Database

1. Start Apache and MySQL from XAMPP.
2. Open phpMyAdmin.
3. Create the database named company_db.
4. Configure the required database tables according to the application’s database queries.

4. Configure the Groq API

Configure your Groq API key securely in the backend configuration.

Do not commit API keys or other credentials to GitHub.

5. Run the Application

Open your browser and visit:

http://localhost/CompanyInfoAI/

🎯 Project Objective

The main objective of CompanyInfoAI is to simplify company research and website analysis through Artificial Intelligence.

Instead of manually visiting multiple pages and collecting company information, users can enter a domain and receive an organized company intelligence report through a single application.

🔮 Future Improvements

* Advanced company intelligence and market research.
* More detailed competitor analysis.
* Automated financial and business insights.
* Improved website data extraction.
* Advanced SEO scoring and recommendations.
* Export company reports into PDF.
* Enhanced admin analytics and reporting.

👨‍💻 Developer

Harjas Singh Manchanda

BCA Student | AI & Software Development Enthusiast

* GitHub: https://github.com/harjass093-dev
* LinkedIn: https://www.linkedin.com/in/harjas-singh-manchanda-929ba52a6/

⸻

⭐ If you find this project interesting, consider giving the repository a star!
