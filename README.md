# DVC – Data View Controller

**DVC** is a lightweight, PSR-4-compliant PHP framework for building modern web applications and APIs. It comes pre-configured with Bootstrap but is flexible enough to work with any front-end you prefer.

📚 **Documentation:** [https://brayworth.com/docs](https://brayworth.com/docs)

---

## 🚀 Features

- **MVC Architecture** – Clean separation of concerns (Models, Views, Controllers)
- **Built-in CLI Tool** – Generate controllers, serve your app, and more
- **Bootstrap-Ready** – Ships with Bootstrap, easily replaceable
- **Simple & Modern** – No heavy abstractions, just solid structure

---

## AI Coding in This Repo

- AI onboarding and governance: [.github/AI-README.md](.github/AI-README.md)
- AI tooling index: [.github/AI-CODING-INDEX.md](.github/AI-CODING-INDEX.md)
- Primary coding standard: [.github/copilot-instructions.md](.github/copilot-instructions.md)
- API contract parity standard: [.github/prompts/api-contract-maintenance.standard.md](.github/prompts/api-contract-maintenance.standard.md)
- Authentication coordination: [.github/AUTHENTICATION.md](.github/AUTHENTICATION.md)
- Storage and caching: [.github/STORAGE-AND-CACHING.md](.github/STORAGE-AND-CACHING.md)
- AI context rule: In any folder, `README.md` is authoritative for that folder and should be read before planning or making changes there.
- Exception: In `.github/`, use `.github/AI-README.md` as the authoritative governance document.

## 🛠️ Getting Started

### Requirements

- PHP 8.3.36+, 8.4.27+, or 8.5.12+ (within those minor versions)
- Composer

### ↓ Installation

#### 1. create a composer.json

The application relies on the composer autoload features, this (very) basic composer.json file tells the autloader where to look for this application and installs *bravedave/dvc*

*composer.json*
```json
{
  "require": {
    "bravedave/dvc": "*"
  },
  "autoload": {
    "psr-4": {
      "": "src/app/"
    }
  }
}
```

#### 2. install the dependencies, create application and run the Dev server

```bash
composer u
vendor/bin/dvc make::application
vendor/bin/dvc serve
```

Then open [http://localhost:1265](http://localhost:1265) in your browser.

### 🎓 Tutorial

- there is a tutorial [here](src/bravedave/dvc/views/docs/risorsa.md)

---

## 🧰 Command-Line Interface (CLI)

DVC includes a CLI tool to help you scaffold components and run useful commands.

### Usage

```bash
php vendor/bin/dvc [command] [options]
```

### Available Commands

- `serve`
  Start a local PHP development server

- `make::application`
  Creates basic application structures including `public` folder and `src/app/application.php` file

- `make::module <Name>`
  Generate a module framework in `src/app/<Name>` and a controller stub in `controllers`

### Example

```bash
vendor/bin/dvc make::module blog
```

- Creates `src/app/blog/controller.php` and `src/controller/blog.php` with a boilerplate structures.
- Which is available to view at [http://localhost:1265/blog](http://localhost:1265/blog) in your browser.

---

## 📁 Folder Structure

```
src/
├── app/
│   ├── <module>/controller.php
│   └── <module>/views/..
├── controllers/
├── public/
│   └── _mvp.php
├── vendor/
│   └── bin/dvc
├── composer.json
└── README.md
```

---

## 📄 License

Licensed under the MIT License.
