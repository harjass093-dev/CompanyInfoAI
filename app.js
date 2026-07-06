function searchCompany() {
    let domain = document.getElementById("domain").value.trim().toLowerCase();

    // Remove protocol
    domain = domain.replace(/^https?:\/\//i, "");

    // Remove www.
    domain = domain.replace(/^www\./i, "");

    // Remove everything after first slash
    domain = domain.split('/')[0];
    
    // Remove query string and fragment
    domain = domain.split('?')[0];
    domain = domain.split('#')[0];

    // Final trim - remove any whitespace
    domain = domain.trim();

    const errorDiv = document.getElementById("errorMessage");

    // Clear previous errors
    errorDiv.textContent = "";
    // errorDiv.style.display = "none";

    if (!domain || domain.trim() === "") {
        errorDiv.textContent = "❌ Domain is required";
        // errorDiv.style.display = "block";
        showAlert();
        return;
    }

    // Simpler, more reliable domain validation
    // Matches: amazon.in, example.com, sub-domain.co.uk, etc
    const domainRegex = /^([a-z0-9]+(-[a-z0-9]+)*\.)+[a-z0-9]+(-[a-z0-9]+)*$/i;

    console.log("Cleaned Domain:", domain);
    console.log("Regex Test Result:", domainRegex.test(domain));

    if (!domainRegex.test(domain)) {
        errorDiv.textContent = "❌ Invalid domain format (e.g. amazon.in, google.com)";
        // errorDiv.style.display = "block";
        showAlert();
        return;
    }
    
    // Show loader
    document.getElementById("loader").classList.remove("hidden");
    document.getElementById("resultsContainer").classList.add("hidden");

    fetch("search.php", {
        method: "POST",
        headers: {
            "Content-Type": "application/x-www-form-urlencoded"
        },
        body: "domain=" + encodeURIComponent(domain)
    })
    .then(async (res) => {
        const text = await res.text();

        console.log("RAW RESPONSE:", text);

        if (!text || text.trim().startsWith("<")) {
            throw new Error("Server returned HTML instead of JSON");
        }

        let data;
        try {
            data = JSON.parse(text);
        } catch (e) {
            console.error("JSON ERROR:", text);
            throw new Error("Invalid JSON from server");
        }

        return data;
    })
    .then(data => {

        document.getElementById("loader").classList.add("hidden");

        console.log("FULL RESPONSE:", data);

        if (!data.success) {
            errorDiv.textContent = "❌ " + (data.error || "Error occurred");
            // errorDiv.style.display = "block";
            showAlert();
            return;
        }

        const d = data.data;

        if (!d) {
            errorDiv.textContent = "❌ No data returned from server";
            // errorDiv.style.display = "block";
            showAlert();
            return;
        }

        document.getElementById("companyName").innerText = d.name || "N/A";

        const domainLink = document.getElementById("companyDomain");

        const websiteUrl =
            d.website || ("https://" + (d.domain || domain));

        domainLink.innerText = d.domain || domain;
        domainLink.href = websiteUrl;

        document.getElementById("industry").innerText = d.industry || "N/A";
        document.getElementById("location").innerText = d.location || "N/A";
        document.getElementById("overview").innerText = d.overview || "N/A";

        const productsContainer = document.getElementById("products");
        productsContainer.innerHTML = "";

        if (Array.isArray(d.products) && d.products.length > 0) {
            d.products.forEach(product => {
                const tag = document.createElement("span");
                tag.className = "tag";
                tag.innerText = typeof product === "object"
                    ? (product.name || "Unnamed")
                    : product;
                productsContainer.appendChild(tag);
            });
        } else {
            productsContainer.innerHTML = "<p>No products listed</p>";
        }

        const servicesContainer = document.getElementById("services");
        servicesContainer.innerHTML = "";

        if (Array.isArray(d.services) && d.services.length > 0) {
            d.services.forEach(service => {
                const tag = document.createElement("span");
                tag.className = "tag";
                tag.innerText = typeof service === "object"
                    ? (service.name || "Unnamed Service")
                    : service;
                servicesContainer.appendChild(tag);
            });
        } else {
            servicesContainer.innerHTML = "<p>No services listed</p>";
        }

        const social = d.social || {};
        const socialContainer = document.getElementById("socialLinks");
        socialContainer.innerHTML = "";

        const socialLinks = [
            { key: "linkedin", icon: "fab fa-linkedin", label: "LinkedIn" },
            { key: "instagram", icon: "fab fa-instagram", label: "Instagram" },
            { key: "twitter", icon: "fab fa-twitter", label: "Twitter" },
            { key: "facebook", icon: "fab fa-facebook", label: "Facebook" },
            { key: "youtube", icon: "fab fa-youtube", label: "YouTube" }
        ];

        socialLinks.forEach(link => {
            if (social[link.key]) {
                const a = document.createElement("a");
                a.href = social[link.key];
                a.target = "_blank";
                a.className = "social-link";
                a.innerHTML = `<i class="${link.icon}"></i> ${link.label}`;
                socialContainer.appendChild(a);
            }
        });

        if (!socialContainer.innerHTML) {
            socialContainer.innerHTML = "<p>No social media links available</p>";
        }

        const seo = d.seo_analysis || {};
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

        document.getElementById("resultsContainer").classList.remove("hidden");
    })
    .catch(err => {
        document.getElementById("loader").classList.add("hidden");
        console.error("Fetch Error:", err);

        errorDiv.textContent = "❌ " + err.message;
        errorDiv.style.display = "block";
    });
}
function searchHistory() {

    let domain = document.getElementById("historySearch").value.trim().toLowerCase();

    // Remove protocol
    domain = domain.replace(/^https?:\/\//i, "");

    // Remove www.
    domain = domain.replace(/^www\./i, "");

    // Remove everything after first slash
    domain = domain.split('/')[0];

    // Remove query string and fragment
    domain = domain.split('?')[0];
    domain = domain.split('#')[0];

    domain = domain.trim();

    // If empty, return to full history
    if (domain === "") {
        window.location.href = "history.php";
        return;
    }

    // Same validation as main search
    const domainRegex = /^([a-z0-9]+(-[a-z0-9]+)*\.)+[a-z0-9]+(-[a-z0-9]+)*$/i;
 const errorDiv = document.getElementById("errorMessage");
    errorDiv.textContent = "";
    // Allow partial searches like "tesla"
    // Validate only if user entered something that looks like a domain.
    if (domain.includes(".") && !domainRegex.test(domain)) {
        errorDiv.textContent = "❌ Invalid domain format";
        showAlert();
        return;
    }

    window.location.href = "history.php?search=" + encodeURIComponent(domain);
}



function showAlert() {
  const alertEl = document.getElementById('errorMessage');
  
  // 1. Fixed syntax: target the .style property directly
  alertEl.style.display = "block"; 
  
  // Auto hide after 3 seconds (3000ms)
  setTimeout(() => {
    alertEl.style.display = "none";
  }, 5000);
}
