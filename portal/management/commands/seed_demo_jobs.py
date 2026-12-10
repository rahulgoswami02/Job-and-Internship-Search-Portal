from datetime import timedelta

from django.contrib.auth.models import User
from django.core.management.base import BaseCommand, CommandError
from django.db import transaction
from django.utils import timezone

from portal.models import Job


TITLES = [
    "Web Developer",
    "Frontend Developer",
    "Backend Developer",
    "Software Engineer",
    "Data Analyst",
    "Data Scientist",
    "Graphic Designer",
    "Product Manager",
    "QA Engineer",
    "Python Developer",
    "Java Developer",
    "UI/UX Designer",
    "Digital Marketing Associate",
    "Business Analyst",
    "HR Coordinator",
    "Cloud Support Engineer",
    "Mobile App Developer",
    "Content Writer",
    "Sales Associate",
    "Operations Intern",
]
LOCATIONS = [
    "Delhi",
    "New Delhi",
    "Bengaluru",
    "Mumbai",
    "Hyderabad",
    "Chennai",
    "Pune",
    "Kolkata",
    "Jaipur",
    "Ahmedabad",
    "Remote, India",
]
SKILLS = [
    "Python, Django, REST APIs, SQL",
    "JavaScript, React, HTML, CSS",
    "Java, Spring Boot, PostgreSQL",
    "Figma, UI design, prototyping",
    "Excel, SQL, Power BI, reporting",
    "Communication, research, problem solving",
    "AWS, Linux, networking, monitoring",
    "Content writing, SEO, editing",
    "Manual testing, test cases, Jira",
    "Product research, analytics, roadmaps",
]
SALARIES = [
    "₹3–5 LPA",
    "₹5–8 LPA",
    "₹8–12 LPA",
    "₹12–18 LPA",
    "₹12,000–₹20,000 per month",
    "₹20,000–₹35,000 per month",
]
COMPANY_NAMES = [
    "Northstar Technologies",
    "Cedar Peak Digital",
    "Bluebird Analytics",
    "Juniper Systems",
    "Brightpath Innovations",
    "Silverline Software",
    "Meadow Labs",
    "Pinecone Consulting",
    "Sunrise Product Studio",
    "Riverstone Networks",
]
ROLE_DETAILS = {
    "Web Developer": "build responsive pages, connect user interfaces to APIs, and improve site performance",
    "Frontend Developer": "deliver accessible interface components and work with design on polished user experiences",
    "Backend Developer": "develop reliable services, maintain APIs, and improve database-backed application features",
    "Software Engineer": "design, implement, test, and maintain software used by product teams and customers",
    "Data Analyst": "prepare datasets, investigate trends, and turn findings into clear reports for stakeholders",
    "Data Scientist": "explore datasets, evaluate models, and explain analytical findings to cross-functional teams",
    "Graphic Designer": "create digital campaign assets and maintain consistent visual design across channels",
    "Product Manager": "coordinate discovery, prioritize product improvements, and communicate progress across teams",
    "QA Engineer": "write test plans, reproduce issues, and help teams ship reliable product updates",
    "Python Developer": "build Python services, integrate APIs, and contribute to maintainable application code",
    "Java Developer": "implement Java services, review code, and support reliable enterprise application releases",
    "UI/UX Designer": "research user needs, prototype workflows, and refine interfaces with product teams",
    "Digital Marketing Associate": "support campaign planning, review channel performance, and improve search visibility",
    "Business Analyst": "document business needs, analyze processes, and translate requirements for delivery teams",
    "HR Coordinator": "coordinate candidate communication, interview schedules, and day-to-day people operations",
    "Cloud Support Engineer": "investigate cloud service issues, document resolutions, and support platform reliability",
    "Mobile App Developer": "develop mobile features, troubleshoot defects, and improve app performance across devices",
    "Content Writer": "research topics, draft useful content, and edit copy for clarity and search visibility",
    "Sales Associate": "qualify customer needs, maintain account notes, and support a thoughtful sales process",
    "Operations Intern": "help document workflows, coordinate routine tasks, and identify process improvements",
    "Machine Learning Engineer": "prepare model pipelines, evaluate experiments, and support production machine-learning features",
    "Cybersecurity Analyst": "review security alerts, document findings, and help teams follow secure operating practices",
    "DevOps Engineer": "improve deployment workflows, maintain automation, and monitor service health",
    "Cloud Engineer": "support cloud infrastructure, improve operational documentation, and automate routine tasks",
    "Customer Support Associate": "respond to customer questions, investigate product issues, and share clear solutions",
    "Sales Executive": "build customer relationships, follow up on qualified opportunities, and maintain accurate records",
    "HR Associate": "support hiring coordination, maintain people records, and help improve employee processes",
    "Digital Marketing Executive": "coordinate digital campaigns, monitor engagement, and prepare performance reports",
    "Full Stack Developer": "deliver user-facing features and supporting services in collaboration with product and design",
}
DESCRIPTION_STYLES = [
    "Work with a cross-functional team, take part in planning and code or content reviews, and share progress with stakeholders.",
    "Collaborate with experienced teammates, document your work, and contribute to reliable, customer-focused outcomes.",
    "Help deliver practical improvements, investigate issues, and communicate decisions clearly across the team.",
]


class Command(BaseCommand):
    help = "Create clearly labeled sample opportunities for local search testing."

    def add_arguments(self, parser):
        parser.add_argument("--count", type=int, default=100000, help="Target number of demo listings (default: 100000).")

    @transaction.atomic
    def handle(self, *args, **options):
        target_count = options["count"]
        if target_count < 1:
            raise CommandError("--count must be at least 1.")

        existing_count = Job.objects.filter(is_demo=True).count()
        missing_count = max(target_count - existing_count, 0)
        company_count = min(100, max(1, (target_count + 999) // 1000))
        companies = self._get_companies(company_count)

        for offset in range(0, missing_count, 1000):
            batch = []
            upper_bound = min(offset + 1000, missing_count)
            for position in range(offset, upper_bound):
                index = existing_count + position
                title = TITLES[index % len(TITLES)]
                job_type = "Internship" if index % 2 else "Job"
                batch.append(
                    Job(
                        company=companies[index % len(companies)],
                        title=title,
                        job_type=job_type,
                        description=(
                            f"Sample {job_type.lower()} opportunity for a {title.lower()} to support "
                            "a collaborative team, contribute to day-to-day projects, and learn "
                            "industry practices. This generated listing is for local product "
                            "demonstrations only and is not a live vacancy."
                        ),
                        requirements="Relevant coursework or experience; clear communication; willingness to learn.",
                        skills_required=SKILLS[index % len(SKILLS)],
                        location=LOCATIONS[index % len(LOCATIONS)],
                        salary=SALARIES[index % len(SALARIES)],
                        last_date=timezone.localdate() + timedelta(days=2 + index % 14),
                        is_active=True,
                        is_demo=True,
                    )
                )
            Job.objects.bulk_create(batch, batch_size=1000)

        self._refresh_demo_dates()
        total_count = Job.objects.filter(is_demo=True).count()
        self.stdout.write(
            self.style.SUCCESS(
                f"Demo listings ready: {total_count} (added {missing_count}). "
                "These are sample records, not real vacancies."
            )
        )

    def _get_companies(self, company_count):
        companies = []
        for number in range(1, company_count + 1):
            username = f"demo-employer-{number:03d}"
            company, created = User.objects.get_or_create(
                username=username,
                defaults={"email": f"{username}@example.invalid"},
            )
            if created:
                company.set_unusable_password()
                company.save(update_fields=["password"])
            profile = company.profile
            profile.role = "company"
            profile.company_name = f"{COMPANY_NAMES[(number - 1) % len(COMPANY_NAMES)]} (Sample)"
            profile.save(update_fields=["role", "company_name"])
            companies.append(company)
        return companies

    def _refresh_demo_dates(self):
        today = timezone.localdate()
        now = timezone.now()
        batch = []
        fields = ["pk", "title", "job_type", "location", "skills_required", "requirements", "description", "last_date", "created_at"]
        for job in Job.objects.filter(is_demo=True).only(*fields).iterator(chunk_size=2000):
            if job.title.casefold() == "webdeveloper":
                job.title = "Web Developer"
            responsibilities = ROLE_DETAILS.get(
                job.title,
                "contribute to team projects, document decisions, and help deliver dependable customer outcomes",
            )
            job.description = (
                f"Sample {job.job_type.lower()} opportunity in {job.location}. "
                f"The role will {responsibilities}. {DESCRIPTION_STYLES[job.pk % len(DESCRIPTION_STYLES)]} "
                "Sample listing for product demonstration only; this is not a live vacancy and applications are not sent to an employer."
            )
            job.requirements = (
                f"Relevant skills: {job.skills_required or 'communication, research, and problem solving'}. "
                "Clear communication and willingness to learn. Sample requirements for demonstration only."
            )
            job.last_date = today + timedelta(days=2 + job.pk % 14)
            job.created_at = now - timedelta(days=job.pk % 46, hours=(job.pk * 7) % 12)
            batch.append(job)
            if len(batch) == 1000:
                Job.objects.bulk_update(batch, ["title", "description", "requirements", "last_date", "created_at"], batch_size=1000)
                batch.clear()
        if batch:
            Job.objects.bulk_update(batch, ["title", "description", "requirements", "last_date", "created_at"], batch_size=1000)
