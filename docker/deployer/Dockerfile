# The image the deploy jobs run in (see .gitlab-ci.yml), with the SSH client they need already installed, so a deploy
# doesn't install it each time. The build-deployer job rebuilds it with the build cache, which PIPELINE_CACHE_PERIOD
# resets every PIPELINE_CACHE_TTL seconds, so it's never further behind on security updates than that.
FROM debian:13

ARG DEBIAN_FRONTEND=noninteractive

# Which period of PIPELINE_CACHE_TTL seconds this is built in, which the pipeline passes in, so the cache is only
# reused within the same period.
ARG PIPELINE_CACHE_PERIOD

RUN apt-get update \
    && apt-get dist-upgrade --yes \
    && apt-get install --yes --no-install-recommends openssh-client \
    && rm --recursive --force /var/lib/apt/lists/*
