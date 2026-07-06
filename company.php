<?php

require_once "db.php";

$domain = $_GET['domain'] ?? '';

if (!$domain) {
    die("Domain missing");
}

$stmt = $conn->prepare("
SELECT *
FROM companies
WHERE domain=?
LIMIT 1
");

$stmt->bind_param("s", $domain);
$stmt->execute();

$result = $stmt->get_result();

$data = $result->fetch_assoc();

if (!$data) {
    header("Location: history.php?error=not_found");
    exit();
}

$data['products'] =
    json_decode($data['products'], true);

$data['services'] =
    json_decode($data['services'], true);

$data['social'] =
    json_decode($data['social'], true);

$data['seo_analysis'] =
    json_decode($data['seo_analysis'], true);
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">

    <title><?= htmlspecialchars($data['name']) ?></title>

    <link rel="stylesheet"
        href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

    <link rel="stylesheet" href="style.css">

    <style>
        .header-section {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
        }

        .back-btn {
            display: inline-block;
            background: #38bdf8;
            color: #0f172a;
            padding: 10px 20px;
            border-radius: 6px;
            text-decoration: none;
            font-weight: bold;
            transition: 0.3s;
        }


        .header-section h1 {
            margin: 0;
            flex: 1;
        }
    </style>

</head>

<body>

    <div class="container">

        <div class="header-section">
            <h1>Company Details</h1>
            <a class="back-btn" href="history.php">
                ← Back to Listing
            </a>
        </div>

        <div id="resultsContainer">

            <div class="card">
                <h3>Company Name</h3>
                <p id="companyName"></p>
            </div>

            <div class="card">
                <h3>Domain</h3>
                <p id="companyDomain">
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
                <div id="products" class="taglist">

                </div>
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
        <script>
            const d = <?= json_encode($data); ?>;

            /* =========================
            BASIC INFO
            ========================= */

            document.getElementById("companyName").innerText =
                d.name || "N/A";

            document.getElementById("companyDomain").innerHTML =
                `<a href="https://${d.domain}" target="_blank">${d.domain}</a>`;

            document.getElementById("industry").innerText =
                d.industry || "N/A";

            document.getElementById("location").innerText =
                d.location || "N/A";

            document.getElementById("overview").innerText =
                d.overview || "N/A";

            /* =========================
            PRODUCTS
            ========================= */

            const productsContainer =
                document.getElementById("products");

            productsContainer.innerHTML = "";

            if (Array.isArray(d.products)) {

                d.products.forEach(product => {

                    const tag = document.createElement("span");
                    tag.className = "tag";

                    if (typeof product === "object") {
                        tag.innerText =
                            product.name || "Unknown";
                    } else {
                        tag.innerText = product;
                    }

                    productsContainer.appendChild(tag);

                });

            }

            /* =========================
            SERVICES
            ========================= */

            const servicesContainer =
                document.getElementById("services");

            servicesContainer.innerHTML = "";

            if (Array.isArray(d.services)) {

                d.services.forEach(service => {

                    const tag = document.createElement("span");
                    tag.className = "tag";

                    if (typeof service === "object") {
                        tag.innerText =
                            service.name || "Unknown";
                    } else {
                        tag.innerText = service;
                    }

                    servicesContainer.appendChild(tag);

                });

            }
            /* =========================
            SEO
            ========================= */

            const seo =
                d.seo_analysis || {};

            document.getElementById("seoAnalysis").innerHTML = `
<div><b>Meta Title:</b> ${seo.meta_title || "N/A"}</div>
<div><b>Meta Description:</b> ${seo.meta_description || "N/A"}</div>
<div><b>Heading Structure:</b> ${seo.heading_structure || "N/A"}</div>
<div><b>Content Quality:</b> ${seo.content_quality || "N/A"}</div>
<div><b>Internal Linking:</b> ${seo.internal_linking || "N/A"}</div>
<div><b>Image ALT:</b> ${seo.image_alt || "N/A"}</div>
<div><b>Technical SEO:</b> ${seo.technical_seo || "N/A"}</div>
<div><b>Page Speed:</b> ${seo.page_speed || "N/A"}</div>
<div><b>Schema:</b> ${seo.schema || "N/A"}</div>
<div><b>Keywords:</b> ${seo.keywords || "N/A"}</div>
`;
            /* =========================
            SOCIAL MEDIA
            ========================= */

            const social = d.social || {};

            const socialContainer =
                document.getElementById("socialLinks");

            socialContainer.innerHTML = "";

            const socialLinks = [{
                    key: "linkedin",
                    icon: "fab fa-linkedin",
                    label: "LinkedIn"
                },
                {
                    key: "instagram",
                    icon: "fab fa-instagram",
                    label: "Instagram"
                },
                {
                    key: "twitter",
                    icon: "fab fa-twitter",
                    label: "Twitter"
                },
                {
                    key: "facebook",
                    icon: "fab fa-facebook",
                    label: "Facebook"
                },
                {
                    key: "youtube",
                    icon: "fab fa-youtube",
                    label: "YouTube"
                }
            ];

            socialLinks.forEach(link => {

                if (social[link.key]) {

                    const a = document.createElement("a");

                    a.href = social[link.key];
                    a.target = "_blank";

                    a.className = "social-link";

                    a.innerHTML =
                        `<i class="${link.icon}"></i> ${link.label}`;

                    socialContainer.appendChild(a);

                }

            });
        </script>

</body>

</html>