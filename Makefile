# Thin wrappers over the bash scripts (the scripts are canonical; Windows users run them with Git Bash).
.PHONY: setup up verify check smoke assets clean-caches

setup:        ## build the environment
	bash init.sh

up:           ## serve on :8000
	bash scripts/serve.sh

verify:       ## static + runtime
	bash scripts/verify.sh

check:        ## static + runtime + HTTP smoke (app must be running)
	bash scripts/verify.sh full

smoke: check

assets:       ## rebuild storefront/admin assets into public/build (gitignored)
	npm run build

clean-caches: ## safe cache reset (does not touch the database)
	php artisan optimize:clear
