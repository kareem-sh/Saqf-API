# Saqf Directory API

![Version](https://img.shields.io/badge/Version-1.6.0-blue) ![WordPress](https://img.shields.io/badge/WordPress-5.0%2B-green) ![Status](https://img.shields.io/badge/Status-Active-success)

## 📋 Overview

The **Saqf Directory API** is a custom WordPress REST API solution designed to expose structured directory data to external platforms (Mobile Apps, Web Applications). It provides optimized endpoints for querying Directory Posts (`directory_dir_ltg`) and Taxonomy Terms (`directory_dir_cat`), featuring intelligent metadata parsing and strict data formatting.

### Key Features

- **Structured Responses:** Returns cleaned and formatted JSON, removing internal WordPress meta keys.
- **Advanced Filtering:** Supports filtering by taxonomy name, slug, title, and address.
- **Smart Location Data:** Automatically parses `_drts_location_address` into usable JSON objects (Lat/Lng/Display Address).
- **CORS Enabled:** Configured for cross-origin resource sharing for app integration.

---

## ⚙️ Installation

1. Clone or unzip the repository into your WordPress plugins directory:

   ```
   wp-content/plugins/saqf-directory-api
   ```

2. Activate the plugin via the WordPress Admin Dashboard.
3. **Prerequisite:** Ensure the custom post type `directory_dir_ltg` and taxonomy `directory_dir_cat` are registered by your theme or main directory plugin.

---

## 🔐 Authentication

| Method  | Header Key  | Description                                           |
| ------- | ----------- | ----------------------------------------------------- |
| API Key | `x-api-key` | **Currently in Dev Mode.** Validation returns `true`. |

> **Security Note:** For production deployment, uncomment the API Key validation logic inside `directory-posts-rest-api.php` to enforce hash-based key verification.

---

## 📡 API Endpoints

## 1. Retrieve Directory Posts

Fetches a paginated list of directory items with associated metadata, taxonomy terms, and media.

- **URL:** `/wp-json/directory/v3/posts`
- **Method:** `GET`

### Query Parameters

| Parameter           | Type   | Description                       | Example                     |
| ------------------- | ------ | --------------------------------- | --------------------------- |
| `per_page`          | int    | Items per page (Default: 50)      | `?per_page=10`              |
| `page`              | int    | Pagination index                  | `?page=1`                   |
| `title`             | string | Search by post title              | `?title=spa`                |
| `term_slug`         | string | Filter by Taxonomy Slug           | `?term_slug=restaurants`    |
| `directory_dir_cat` | string | Filter by Taxonomy Name           | `?directory_dir_cat=Hotels` |
| `display_address`   | string | Filter by Address (Partial Match) | `?display_address=Riyadh`   |

> **Filter Logic (Taxonomy Parameters):** The parameters `term_slug` and `directory_dir_cat` are combined using **AND logic and do not override each other**.
>
> When both are provided, the API builds a single `tax_query` array and applies them together, meaning results must satisfy **both conditions simultaneously**.
>
> Example:
> `?term_slug=restaurants&directory_dir_cat=Hotels`
> → Returns posts that match the "restaurants" slug AND belong to the "Hotels" category, rather than one replacing the other.

### Sample Response

```json
{
  "total": 42,
  "pages": 5,
  "posts": [
    {
      "id": 101,
      "title": "Luxury Spa Center",
      "content": "<p>Full details here...</p>",
      "status": "publish",
      "type": "directory_dir_ltg",
      "slug": "luxury-spa-center",
      "featured_image": "https://site.com/wp-content/uploads/img.jpg",
      "meta": {
        "_drts_location_address": {
          "display_address": "Olaya St, Riyadh",
          "latitude": "24.7136",
          "longitude": "46.6753"
        }
      },
      "taxonomy_details": [
        {
          "term_id": 10,
          "term_slug": "wellness",
          "term_title": "Wellness",
          "link": "https://site.com/cat/wellness"
        }
      ],
      "attachments": ["https://site.com/wp-content/uploads/gallery1.jpg"]
    }
  ]
}
```

### Response Fields (Posts)

| Field              | Type   | Description                        |
| ------------------ | ------ | ---------------------------------- |
| `id`               | int    | Post ID                            |
| `title`            | string | Directory listing title            |
| `content`          | string | HTML content body                  |
| `status`           | string | Post status                        |
| `type`             | string | Post type                          |
| `slug`             | string | URL slug                           |
| `featured_image`   | string | Main image URL                     |
| `meta`             | object | Parsed metadata including location |
| `taxonomy_details` | array  | Associated categories              |
| `attachments`      | array  | Gallery image URLs                 |

---

## 2. Retrieve Taxonomy Terms

Fetches all categories/terms associated with the directory, including hierarchy and content count.

- **URL:** `/wp-json/directory/v3/taxonomy`
- **Method:** `GET`

### Sample Response

```json
[
  {
    "term_id": 8,
    "term_slug": "clinics",
    "term_title": "Clinics",
    "term_parent": 0,
    "entity_term_content_count": 0,
    "meta": [],
    "link": "http://localhost/saqf/directory_dir_cat/clinics/"
  },
  {
    "term_id": 9,
    "term_slug": "restaurants",
    "term_title": "Restaurants",
    "term_parent": 0,
    "entity_term_content_count": 12,
    "meta": [],
    "link": "http://localhost/saqf/directory_dir_cat/restaurants/"
  }
]
```

### Response Fields (Taxonomy)

| Field                       | Type   | Description                          |
| --------------------------- | ------ | ------------------------------------ |
| `term_id`                   | int    | Unique ID of the taxonomy term       |
| `term_slug`                 | string | URL-friendly slug                    |
| `term_title`                | string | Display name of the term             |
| `term_parent`               | int    | Parent term ID (0 if top-level)      |
| `entity_term_content_count` | int    | Number of directory posts associated |
| `meta`                      | array  | Additional term metadata             |
| `link`                      | string | Public URL to the term archive page  |

---

## ✅ Example Usage

### Fetch Posts

```
GET https://example.com/wp-json/directory/v3/posts?term_slug=restaurants&per_page=5
```

### Fetch All Taxonomy Terms

```
GET https://example.com/wp-json/directory/v3/taxonomy
```

---

## 🛠 Developer Notes

- The taxonomy query handler was refactored by converting:

```php
$tax_queries = [];
```

This ensures it behaves strictly as an array structure to support combining multiple taxonomy filters with AND logic (especially for `term_slug` and `directory_dir_cat`).

- The API sanitizes all output by removing private or unnecessary WordPress meta keys.

- Location fields are auto-parsed from serialized meta into clean JSON objects.

- Supports multiple taxonomy filters using logical AND.

- The API sanitizes all output by removing private or unnecessary WordPress meta keys.

- Location fields are auto-parsed from serialized meta into clean JSON objects.

- Supports multiple taxonomy filters using logical AND.

---

## 🧩 Compatibility

- WordPress 5.0+
- PHP 7.2+
- Compatible with most directory themes supporting `directory_dir_ltg`

---
