from datetime import timedelta

from django.contrib.auth.models import User
from django.core.management import call_command
from django.test import TestCase
from django.urls import reverse
from django.utils import timezone

from .models import Application, Job


class JobSearchTests(TestCase):
    def setUp(self):
        self.company = User.objects.create_user(username="employer", password="test-pass-123")
        self.company.profile.role = "company"
        self.company.profile.company_name = "Example Studio"
        self.company.profile.save()

    def create_job(self, **overrides):
        fields = {
            "company": self.company,
            "title": "Junior Engineer",
            "job_type": "Job",
            "description": "Build software for customers.",
            "skills_required": "Python, Django",
            "location": "Bengaluru",
        }
        fields.update(overrides)
        return Job.objects.create(**fields)

    def test_search_combines_keyword_location_and_type_filters(self):
        matching = self.create_job()
        self.create_job(title="Python Developer", location="Mumbai")
        self.create_job(title="Django Intern", job_type="Internship")
        self.create_job(title="Archived Engineer", is_active=False)

        response = self.client.get(
            reverse("job_list"),
            {"q": "Python Django", "location": "Bengaluru", "type": "Job"},
        )

        self.assertEqual(response.status_code, 200)
        self.assertEqual(list(response.context["jobs"]), [matching])

    def test_empty_search_guides_anonymous_users_to_employer_registration(self):
        response = self.client.get(reverse("job_list"))

        self.assertContains(response, reverse("register") + "?role=company")
        registration = self.client.get(reverse("register"), {"role": "company"})
        self.assertEqual(registration.context["form"]["role"].value(), "company")

    def test_empty_search_guides_companies_to_post_an_opportunity(self):
        self.client.force_login(self.company)

        response = self.client.get(reverse("job_list"))

        self.assertContains(response, reverse("job_create"))
        self.assertContains(response, "Post your first opportunity")

    def test_company_post_is_available_in_job_search(self):
        self.client.force_login(self.company)
        response = self.client.post(
            reverse("job_create"),
            {
                "title": "Python Developer",
                "job_type": "Job",
                "description": "Build web applications.",
                "requirements": "Django experience",
                "skills_required": "Python, Django",
                "location": "Bengaluru",
                "salary": "₹8 LPA",
                "is_active": "on",
            },
        )

        self.assertRedirects(response, reverse("dashboard"))
        results = self.client.get(reverse("job_list"), {"q": "Python Django", "location": "Bengaluru"})
        self.assertContains(results, "Python Developer")

    def test_search_fills_to_ten_with_labeled_demo_listings(self):
        for index in range(12):
            self.create_job(
                title="Webdeveloper",
                location="Delhi",
                is_demo=True,
                last_date=timezone.localdate() + timedelta(days=5),
            )

        response = self.client.get(
            reverse("job_list"),
            {"q": "webdeloper", "location": "Delhi", "type": "Job"},
        )

        self.assertEqual(response.context["match_count"], 0)
        self.assertEqual(len(response.context["recommended_jobs"]), 10)
        self.assertContains(response, "Related demo listings")
        self.assertContains(response, "Apply now")
        self.assertContains(response, "Posted")
        self.assertContains(response, "Registration closes in 5 days")
        self.assertEqual(response.content.count(b'class="job-card"'), 10)
        self.assertContains(response, reverse("apply_job", args=[response.context["recommended_jobs"][0].pk]))

    def test_demo_application_is_explicitly_identified_as_a_simulation(self):
        job = self.create_job(is_demo=True)
        student = User.objects.create_user(username="student", password="test-pass-123")
        self.client.force_login(student)

        response = self.client.get(reverse("apply_job", args=[job.pk]))

        self.assertContains(response, "will not be sent to a real employer")
        submitted = self.client.post(
            reverse("apply_job", args=[job.pk]),
            {"cover_letter": "This is a demo application."},
            follow=True,
        )

        self.assertContains(submitted, "Demo application saved")
        self.assertEqual(Application.objects.filter(job=job, student=student).count(), 1)

    def test_expired_jobs_cannot_be_applied_to(self):
        job = self.create_job(last_date=timezone.localdate() - timedelta(days=1))
        student = User.objects.create_user(username="applicant", password="test-pass-123")
        self.client.force_login(student)

        response = self.client.get(reverse("apply_job", args=[job.pk]))

        self.assertEqual(response.status_code, 404)


class SeedDemoJobsCommandTests(TestCase):
    def test_seed_command_is_repeatable_and_respects_target_count(self):
        call_command("seed_demo_jobs", count=12, verbosity=0)
        call_command("seed_demo_jobs", count=12, verbosity=0)

        self.assertEqual(Job.objects.filter(is_demo=True).count(), 12)
