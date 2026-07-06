<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>AI Company Lookup</title>

    <!-- FONT AWESOME (SOCIAL ICONS) -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

    <link rel="stylesheet" href="style.css">
</head>
<body>
<div class="container">
<a href="index.php" style="text-decoration: none;color:white;">
    <h1>AI Company Lookup</h1>
    </a>
<div class="search-box">

    <input
        type="text"
        id="domain"
        placeholder="Enter domain (e.g. nvidia.com)"
        onkeypress="if(event.key === 'Enter') searchCompany()">

    <button onclick="searchCompany()">Search</button>

    <button onclick="window.location.href='history.php'">
        Search History
    </button>

</div>

<div id="errorMessage" class="error-message"></div>
    

    <div id="loader" class="loader hidden">
        <div class="spinner"></div>
        <div class="loader-text">
            Generating AI Company Report...
        </div>
    </div>
  
    <div id="resultsContainer" class="hidden">

        <div class="card">
            <h3>Company Name</h3>
            <p id="companyName"></p>
        </div>

       <div class="card">
    <h3>Domain</h3>
    <p>
        <a id="companyDomain"
           href="#"
           target="_blank"
           rel="noopener noreferrer">
        </a>
    </p>
</div>

        <div class="card">
            <h3>Industry</h3>
            <p id="industry"></p>
        </div>

        <div class="card">
            <h3>Location</h3>
            <p id="location"></p>
        </div>

        <div class="card">
            <h3>Overview</h3>
            <p id="overview"></p>
        </div>

        <div class="card">
            <h3>SEO Analysis</h3>
            <div id="seoAnalysis"></div>
        </div>

        <div class="card">
            <h3>Products</h3>
            <div id="products" class="taglist"></div>
        </div>

        <div class="card">
            <h3>Services</h3>
            <div id="services" class="taglist"></div>
        </div>

        <div class="card">
            <h3>Social Media</h3>
            <div id="socialLinks" class="socialBox"></div>
        </div>

    </div>

</div>

<script src="app.js?v=999"></script>
</body>
</html>