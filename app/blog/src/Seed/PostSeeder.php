<?php

declare(strict_types=1);

namespace App\Blog\Seed;

use App\Blog\Entity\Post;
use App\Blog\Repository\PostRepository;
use App\Blog\Service\PostReadTimeEstimator;
use DateTimeImmutable;
use Marko\Database\Seed\Seeder;
use Marko\Database\Seed\SeederInterface;

#[Seeder(name: 'posts', order: 20)]
readonly class PostSeeder implements SeederInterface
{
    /** @var list<array{title: string, slug: string, category: string, summary: string, content: string, publishedAt: string}> */
    private const array POSTS = [
        [
            'title' => 'Moving a small homelab from Compose to k3s without losing the plot',
            'slug' => 'moving-homelab-compose-to-k3s',
            'category' => 'Kubernetes',
            'summary' => 'A measured migration plan for a single-node cluster, including storage, health checks, and the services I chose to leave alone.',
            'publishedAt' => '2026-12-14',
            'content' => <<<'MD'
## Why move a working stack?

My Compose stack was doing its job. I moved a handful of services to k3s because I wanted to learn how Kubernetes behaves on hardware I control, not because one machine needed orchestration. That distinction kept the project small enough to finish. The goal was to learn deployments, service discovery, storage, and upgrades without turning every container into a platform project.

Before changing anything, I made an inventory: service name, image, ports, environment variables, mounted paths, dependencies, and backup location. I marked each service as stateless or stateful. That sounds mundane, but it answered the important question: what would I actually lose if a test deployment went wrong?

I chose a stateless internal service first. It had a health endpoint, no local files, and a simple way to verify requests. That gave me a safe place to learn the difference between a Pod, a Deployment, and a Service before I had to think about databases.

## Make the deployment explicit

The first useful manifest was intentionally boring. It described one replica, a named container port, and probes that tell Kubernetes whether the process has started and can receive traffic:

```yaml
apiVersion: apps/v1
kind: Deployment
metadata:
  name: notes-api
  namespace: home
spec:
  replicas: 1
  selector:
    matchLabels:
      app: notes-api
  template:
    metadata:
      labels:
        app: notes-api
    spec:
      containers:
        - name: app
          image: ghcr.io/example/notes-api:1.4.2
          ports:
            - name: http
              containerPort: 8080
          readinessProbe:
            httpGet:
              path: /health/ready
              port: http
            initialDelaySeconds: 3
            periodSeconds: 10
          livenessProbe:
            httpGet:
              path: /health/live
              port: http
            initialDelaySeconds: 10
            periodSeconds: 20
---
apiVersion: v1
kind: Service
metadata:
  name: notes-api
  namespace: home
spec:
  selector:
    app: notes-api
  ports:
    - name: http
      port: 80
      targetPort: http
```

The readiness probe controls whether a pod receives Service traffic. The liveness probe is different: a failure can cause a restart. I only used endpoints whose behavior I understood; a probe that depends on every downstream service can make a temporary database outage restart otherwise healthy application processes.

I applied the manifest and checked each layer rather than jumping straight to the browser:

```sh
kubectl apply -f notes-api.yaml
kubectl -n home rollout status deployment/notes-api
kubectl -n home get pods,services
kubectl -n home logs deployment/notes-api
```

When the pod was ready, I tested the Service from inside the cluster. Only after that worked did I connect the ingress route. This separated application startup problems from DNS and ingress configuration problems.

## Storage was the real migration

The confusing part was not writing YAML. It was deciding what a persistent volume meant on one node. I used a local-path provisioner and documented that the data was tied to that machine. A PersistentVolumeClaim makes the dependency explicit; it does not make a disk redundant or a backup.

For each stateful service I stopped writes, took a fresh backup, copied the data, checked file ownership, and started the new pod before switching traffic. I verified record counts and did a small read/write check. I kept the Compose definition intact until I had tested a restore. That gave me a rollback path based on data, not optimism.

I also resisted putting every setting into a ConfigMap. Non-secret configuration belongs there; credentials do not. For the latter I created a Secret and referred to it from the pod environment. A Kubernetes Secret is an API object with access controls, not automatically encrypted storage in every cluster configuration, so I still restricted access and kept source values out of Git.

## Leave the stable parts alone

I did not migrate every container. A service with a stable Compose setup stayed there while I learned the cluster’s ingress, DNS, and upgrade behavior. Docker Compose and Kubernetes can coexist during a gradual migration; there is no prize for converting the whole host in one weekend.

Before moving a stateful service, I wrote down the exact restore steps and checked that a backup could be read. Before an upgrade, I checked the k3s release notes, saved the manifests, and confirmed I had enough disk space. On one node, a cluster upgrade is also a host maintenance event: there is no second worker to absorb the workload.

The useful result was a better map of my infrastructure, not a larger pile of manifests. If you are trying this at home, pick one service, write down how to restore it, and decide what failure you are willing to accept before moving data.
MD,
        ],
        [
            'title' => 'What I changed after my Compose stack became hard to debug',
            'slug' => 'debugging-a-growing-compose-stack',
            'category' => 'Docker',
            'summary' => 'How service boundaries, health checks, and explicit network names made a growing self-hosted Compose project easier to reason about.',
            'publishedAt' => '2026-11-28',
            'content' => <<<'MD'
## The problem was not the number of containers

I had a small Compose project where every new service seemed to add another implicit dependency. A container could start before its database was ready, environment variables were repeated in several places, and I could not tell whether a failed request came from DNS, the proxy, or the application.

I stopped adding services for a day and drew the request path. That exposed two avoidable problems: names depended on the default network, and `depends_on` was being treated as a readiness check. Neither assumption was safe.

## Make startup conditions observable

I added health checks only where a useful probe existed. A database check verified that the server accepted connections; an application check exercised a cheap endpoint. Compose can wait for a dependency marked healthy, but that is a startup aid, not a promise that the dependency will remain available.

I also named the networks and kept public-facing services separate from databases. The proxy joined the edge network, while application and database traffic stayed on an internal network. The result was easier to inspect with `docker compose ps`, `logs`, and `exec`.

## Prefer a small source of truth

I moved repeated values into a single environment file and kept secrets out of the Compose document. I avoided a large template system: when a setting is different between two services, seeing it directly is often more useful than saving a few lines.

The best change was a short runbook beside the Compose file: startup order, backup command, restore command, and the one command that checks the proxy. It turned debugging from guesswork into a sequence of checks.
MD,
        ],
        [
            'title' => 'Choosing boring PHP boundaries for a small backend',
            'slug' => 'boring-php-backend-boundaries',
            'category' => 'PHP',
            'summary' => 'A practical separation of HTTP, application, and persistence concerns that keeps a solo PHP project testable without building a framework.',
            'publishedAt' => '2026-11-10',
            'content' => <<<'MD'
## A small project still benefits from boundaries

When I start a PHP backend, I try to make the request path legible before I add abstractions. The controller translates HTTP input, an application service makes the decision, and a repository handles persistence. That is enough structure for many solo projects.

The boundary matters most when the same operation is used in more than one place. If a controller contains the query, validation, and response mapping, a second entry point tends to copy the whole method. Moving the decision into a service lets the HTTP layer stay thin without pretending every class needs an interface.

## Types make the boring path safer

Typed properties and explicit return types catch mistakes close to their source. I prefer a value like `?DateTimeImmutable` to a date string that changes shape between database rows and JSON. The conversion belongs at a boundary, not sprinkled through templates.

I also keep nullability honest. A draft post can have no publication date; a public article cannot. Those are different states, and the query for public content should express the distinction rather than relying on a controller to remember it.

## Do not abstract tomorrow’s requirements

I add a repository method when it gives the rest of the application a useful capability, not because every query deserves a class. I add an interface when a real substitution or test seam benefits from it. Until then, a concrete repository with a narrow service above it is easy to follow.

The goal is not architectural ceremony. It is a request path where each class has one reason to change and a test can exercise the behavior without depending on private implementation details.
MD,
        ],
        [
            'title' => 'A tiny Node router that uses the platform instead of a dependency',
            'slug' => 'tiny-node-router-native-apis',
            'category' => 'JavaScript',
            'summary' => 'A small routing experiment using URL parsing and Web Streams, with explicit matching and a clear boundary for middleware.',
            'publishedAt' => '2026-10-22',
            'content' => <<<'MD'
## Keep the router smaller than the application

I wanted to understand how much routing code a small Node service actually needed. The first version only had to match a method and a path, call a handler, and turn the result into a Response. I deliberately left plugin hooks and route compilation out.

The platform already gives us a URL parser. I construct a URL from the request target and configured origin, then match the pathname against registered patterns. URLPattern can represent parameterized paths where it is available, but the router still needs to define what happens when two patterns overlap. I made registration order explicit instead of hiding that behavior.

## Make the handler contract boring

Each handler receives the request and a small params object. It returns a Response, so headers and status are not hidden in a second response format. A top-level dispatcher catches expected route errors and leaves unexpected exceptions for the application’s error boundary.

For streaming bodies, I pass through the Web Stream rather than buffering it. That keeps memory use predictable for larger responses. It also means the router must respect request methods and avoid reading a body twice.

## What I would not build

This experiment did not need dependency injection, decorators, route groups, or a custom validation language. If those become requirements, I can add them around a stable dispatch function. Starting without them made the test cases obvious: method mismatch, missing route, decoded parameters, and a handler returning a response.

Native APIs are not automatically better. Their value here was that the code stayed small enough to understand end to end, and the dependency list stayed at zero.
MD,
        ],
        [
            'title' => 'Making a Laravel queue worker predictable in a small deployment',
            'slug' => 'laravel-queue-worker-small-deployment',
            'category' => 'Laravel',
            'summary' => 'A deployment checklist for queue timeouts, retries, worker restarts, and visibility when a Laravel app runs on one modest host.',
            'publishedAt' => '2026-10-05',
            'content' => <<<'MD'
## A queue is a second runtime

I used to think of a queue worker as a background detail of a Laravel application. In deployment it is a separate long-running process with its own memory, timeout, and restart behavior. Treating it like the web process made failures hard to see.

I started by matching the job timeout to the worker timeout and the queue visibility timeout. The worker must get enough time to finish a legitimate job, while the queue must not hand the same job to another worker too early. Retries should be limited and delayed; infinite retries turn a poison message into a permanent resource leak.

## Deploy code and workers together

A worker holds the code version it loaded at startup. After deploying, I restart workers so they do not continue processing with stale classes. In Laravel, `queue:restart` asks workers to exit gracefully after their current job; the process supervisor is responsible for bringing them back.

I keep the worker command and process manager configuration in version control, and I check that the worker is actually running after a deploy. A successful HTTP health check does not tell me whether jobs are draining.

## Observe the queue, not only the process

Useful signals include failed jobs, queue depth, oldest-job age, and how long representative jobs take. Even without a dashboard, structured logs around job start and completion make a stuck queue diagnosable.

The small-deployment lesson is simple: define what happens when a job fails, what happens during a release, and how you will notice a backlog before users report it.
MD,
        ],
        [
            'title' => 'Hardening a single VPS before adding another service',
            'slug' => 'hardening-single-vps-before-new-service',
            'category' => 'Docker',
            'summary' => 'A threat-aware checklist for SSH, firewall rules, rootless containers, WireGuard administration, and backups on a single VPS.',
            'publishedAt' => '2026-09-18',
            'content' => <<<'MD'
## Reduce the ways in

Before I deploy another container, I review what is reachable from the public internet. The firewall allows only the ports that serve a real purpose. Administrative access is restricted to a private WireGuard network where possible, and SSH uses keys with password authentication disabled.

I keep one recovery path in mind before changing firewall or SSH settings: provider console access. A hardening change that locks the operator out is not a security improvement.

## Containers are not a security boundary by themselves

For services that do not need elevated privileges, rootless Docker reduces the impact of a container escape. I avoid privileged mode, mount only required paths, and do not mount the Docker socket into an application container. Secrets are injected through a controlled mechanism rather than baked into an image.

I pin important image versions and rebuild regularly. An image digest can make a deployment reproducible, but it does not replace a patching process.

## Backups need a restore test

My backup plan includes application data and the configuration needed to rebuild the host. Copies leave the VPS so a disk or account failure does not take out the only backup. I periodically restore into a separate directory and verify that the result is usable.

The practical checklist is short: list public ports, review exposed mounts, confirm updates, test the restore, and make sure I can still reach the machine after applying network changes. Security work is easier to sustain when it is routine rather than a dramatic one-time project.
MD,
        ],
        [
            'title' => 'Understanding Kubernetes service discovery on a home network',
            'slug' => 'kubernetes-service-discovery-home-network',
            'category' => 'Kubernetes',
            'summary' => 'Following a request through a ClusterIP service, cluster DNS, and ingress helped me separate Kubernetes networking concepts from home-router behavior.',
            'publishedAt' => '2026-08-30',
            'content' => <<<'MD'
## Separate cluster traffic from LAN traffic

I found Kubernetes networking easier to learn after drawing three distinct paths: pod to pod, client to Service, and a device on my home LAN to an application. They are related, but debugging them as one problem hides where packets are going.

A ClusterIP Service gives clients inside the cluster a stable virtual address and selects matching pods. It is not automatically reachable from a laptop on the home network. Cluster DNS resolves a service name such as `api.default.svc.cluster.local`; it does not replace the DNS service on my router.

## Follow one request at a time

When a request failed, I checked DNS from inside a pod, then tested the Service name and port, then checked the endpoint list. Only after the in-cluster path worked did I look at ingress and the external address. That order avoids blaming an ingress controller for an application selector mismatch.

On a small cluster, the ingress controller is the bridge between HTTP traffic and cluster services. Its address still needs to be made reachable from the LAN, either through a load-balancer implementation or a deliberate node-port setup. The home router may also need a DNS override so a friendly hostname points to the right place.

## Keep the mental model honest

CoreDNS answers cluster service names; it does not make every network route valid. A Service selects pods; it does not check that the application is healthy unless readiness is configured. An ingress rule routes HTTP; it does not secure the application automatically.

Writing down those boundaries made my troubleshooting notes much more useful than memorizing a collection of Kubernetes objects.
MD,
        ],
        [
            'title' => 'Testing a Laravel feature without booting a whole world',
            'slug' => 'testing-laravel-feature-with-small-seams',
            'category' => 'Laravel',
            'summary' => 'A testing approach that starts with an observable feature boundary and adds unit-level seams only where they protect meaningful behavior.',
            'publishedAt' => '2026-08-12',
            'content' => <<<'MD'
## Start from what a user can observe

When I add a Laravel feature, I first write down the request and response behavior: which route accepts the request, what validation errors look like, and what persistent state changes. A feature test at that boundary gives me confidence that routing, middleware, and application behavior work together.

That does not mean every test needs a database. A formatter or read-time estimator can be tested as a small public service with known examples. The important part is choosing a seam that reflects a capability instead of asserting that a private helper was called.

## Keep mocks at actual boundaries

I avoid mocking the framework’s own implementation details. A mock is useful when it replaces an external system or makes a slow boundary deterministic. If a test needs five mocks to exercise one decision, the service may be too entangled or the seam may be in the wrong place.

For persistence behavior, a database-backed feature test can verify the record visible after a request. For a calculation, a focused unit test should cover boundary values such as rounding, empty input, and the minimum result.

## Make the suite useful during change

I run the narrow test after each vertical slice, then the full suite before integration. Test names should describe a behavior: “unpublished articles are not shown publicly” is more durable than “repository method called once.”

Tests do not need to mirror the class tree. They need to tell the next person what the application promises. That is especially valuable in a solo project, where the test suite becomes a compact memory of why a decision was made.
MD,
        ],
    ];

    public function __construct(private PostRepository $posts) {}

    public function run(): void
    {
        foreach (self::POSTS as $index => $data) {
            $post = $this->posts->findOneBy(['slug' => $data['slug']]);

            if (!$post instanceof Post) {
                $legacyPost = $this->posts->findOneBy(['slug' => 'post-' . ($index + 1)]);
                $post = $legacyPost instanceof Post ? $legacyPost : new Post();
            }

            $post->title = $data['title'];
            $post->slug = $data['slug'];
            $post->category = $data['category'];
            $post->summary = $data['summary'];
            $post->content = $data['content'];
            $post->readTimeMinutes = PostReadTimeEstimator::estimate($data['content']);
            $post->publishedAt = new DateTimeImmutable($data['publishedAt']);
            $post->updatedAt = new DateTimeImmutable();

            $this->posts->save($post);
        }
    }
}
