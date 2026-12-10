from django.contrib import messages
from django.contrib.auth import login
from django.contrib.auth.views import LoginView
from django.contrib.auth.decorators import login_required
from django.db.models import Q,Case,When,Value,IntegerField,Avg,Count
from django.contrib.auth.models import User
from django.core.paginator import Paginator
from django.utils import timezone
from django.shortcuts import render,redirect,get_object_or_404
from django.utils.http import url_has_allowed_host_and_scheme
from difflib import SequenceMatcher
import re
from .forms import RegisterForm,ProfileForm,ResumeForm,JobForm,ApplicationForm,CompanyReviewForm,MessageForm
from .models import Job,Application,SavedJob,HiddenJob,CompanyReview,Conversation,Message,ApplicationNotification
def home(request):
    jobs=Job.objects.filter(is_active=True).filter(Q(last_date__isnull=True)|Q(last_date__gte=timezone.localdate()))
    if request.user.is_authenticated: jobs=jobs.exclude(hidden_by__user=request.user)
    jobs=jobs.select_related("company","company__profile")[:6]
    saved_ids=set(request.user.saved_jobs.values_list("job_id",flat=True)) if request.user.is_authenticated else set()
    suggestions=list(Job.objects.filter(is_active=True).values_list("title",flat=True).distinct()[:10])
    suggestions+=list(Job.objects.filter(is_active=True).exclude(company__profile__company_name="").values_list("company__profile__company_name",flat=True).distinct()[:8])
    return render(request,"portal/home.html",{"jobs":jobs,"saved_ids":saved_ids,"suggestions":suggestions})
def register(request):
    if request.user.is_authenticated:
        return redirect("dashboard")
    initial={"role":request.GET.get("role")} if request.GET.get("role") in dict(RegisterForm.base_fields["role"].choices) else None
    form=RegisterForm(request.POST or None,initial=initial)
    if request.method=="POST" and form.is_valid():
        user=form.save(); login(request,user); messages.success(request,"Account created.")
        next_url=request.POST.get("next","")
        if next_url and url_has_allowed_host_and_scheme(next_url,allowed_hosts={request.get_host()},require_https=request.is_secure()):
            return redirect(next_url)
        return redirect("dashboard")
    return render(request,"portal/form.html",{"form":form,"heading":"Create an account","auth_form":True,"next":request.GET.get("next","")})

class PortalLoginView(LoginView):
    template_name="portal/login.html"

    def dispatch(self,request,*args,**kwargs):
        if request.user.is_authenticated:
            return redirect("dashboard")
        return super().dispatch(request,*args,**kwargs)
def job_list(request):
    today=timezone.localdate()
    jobs=Job.objects.filter(is_active=True).filter(Q(last_date__isnull=True)|Q(last_date__gte=today)).select_related("company","company__profile")
    q=request.GET.get("q","").strip(); kind=request.GET.get("type",""); loc=request.GET.get("location","").strip()
    if request.user.is_authenticated: jobs=jobs.exclude(hidden_by__user=request.user)
    type_jobs=jobs.filter(job_type=kind) if kind in ["Job","Internship"] else jobs
    location_jobs=_filter_job_location(jobs,loc)
    filtered_jobs=_filter_job_location(type_jobs,loc)
    search_fields=("title","description","requirements","skills_required","salary","company__username","company__profile__company_name")
    search_terms=[term.strip(",;") for term in q.split() if term.strip(",;")]
    matching_jobs=filtered_jobs
    if search_terms:
        for term in search_terms:
            term_filter=Q()
            for field in search_fields: term_filter |= Q(**{f"{field}__icontains":term})
            matching_jobs=matching_jobs.filter(term_filter)
        matching_jobs=matching_jobs.annotate(search_rank=Case(When(title__iexact=q,then=Value(0)),When(title__icontains=q,then=Value(1)),default=Value(2),output_field=IntegerField())).order_by("search_rank","-created_at","-pk")
    match_count=matching_jobs.count()
    page=Paginator(matching_jobs,10).get_page(request.GET.get("page"))
    page_jobs=list(page.object_list)
    recommended_jobs=[]
    if match_count==0 or len(page_jobs)<10:
        pools=[]
        close_title=_closest_job_title(filtered_jobs,q) if match_count==0 and q else None
        if close_title:
            pools.append(filtered_jobs.filter(title__iexact=close_title))
        pools.extend([filtered_jobs,type_jobs,location_jobs,jobs])
        recommended_jobs=_collect_jobs(pools,10-len(page_jobs),{job.pk for job in page_jobs})
    saved_ids=set(request.user.saved_jobs.values_list("job_id",flat=True)) if request.user.is_authenticated else set()
    suggestions=list(Job.objects.filter(is_active=True).values_list("title",flat=True).distinct()[:10])
    suggestions+=list(Job.objects.filter(is_active=True).exclude(company__profile__company_name="").values_list("company__profile__company_name",flat=True).distinct()[:8])
    all_demo_recommendations=bool(recommended_jobs) and all(job.is_demo for job in recommended_jobs)
    return render(request,"portal/jobs.html",{"jobs":page,"recommended_jobs":recommended_jobs,"match_count":match_count,"related_label":"Related demo listings" if all_demo_recommendations else "Related opportunities","q":q,"kind":kind,"location":loc,"saved_ids":saved_ids,"suggestions":suggestions,"has_active_jobs":jobs.exists()})

def _filter_job_location(jobs,location):
    for term in (part.strip(",;") for part in location.split() if part.strip(",;")):
        jobs=jobs.filter(Q(location__icontains=term)|Q(company__profile__location__icontains=term))
    return jobs

def _closest_job_title(jobs,query):
    normalized_query=re.sub(r"[^a-z0-9]","",query.casefold())
    if len(normalized_query)<4:
        return None
    titles=jobs.order_by().values_list("title",flat=True).distinct()[:2000]
    best_title=None
    best_score=0
    for title in titles:
        normalized_title=re.sub(r"[^a-z0-9]","",title.casefold())
        score=SequenceMatcher(None,normalized_query,normalized_title).ratio()
        if score>best_score:
            best_title,best_score=title,score
    return best_title if best_score>=0.72 else None

def _collect_jobs(querysets,limit,excluded_ids):
    collected=[]
    seen=set(excluded_ids)
    for queryset in querysets:
        remaining=limit-len(collected)
        if remaining<=0:
            break
        candidates=queryset.exclude(pk__in=seen).select_related("company","company__profile").order_by("-created_at","-pk")[:remaining]
        for job in candidates:
            collected.append(job)
            seen.add(job.pk)
    return collected

def _get_open_job(pk):
    open_jobs=Job.objects.filter(is_active=True).filter(Q(last_date__isnull=True)|Q(last_date__gte=timezone.localdate()))
    return get_object_or_404(open_jobs,pk=pk)

def job_detail(request,pk):
    job=_get_open_job(pk)
    applied=request.user.is_authenticated and Application.objects.filter(job=job,student=request.user).exists()
    return render(request,"portal/detail.html",{"job":job,"applied":applied})

@login_required
def inbox(request):
    conversations=Conversation.objects.filter(Q(student=request.user)|Q(company=request.user)).select_related("student","company","job")
    return render(request,"portal/inbox.html",{"conversations":conversations})

@login_required
def message_employer(request,pk):
    job=_get_open_job(pk)
    if request.user.profile.role!="student": return redirect("job_detail",pk=pk)
    conversation=Conversation.objects.filter(student=request.user,company=job.company,job=job).first()
    if request.method=="POST":
        form=MessageForm(request.POST)
        if form.is_valid():
            conversation,created=Conversation.objects.get_or_create(student=request.user,company=job.company,job=job)
            Message.objects.create(conversation=conversation,sender=request.user,body=form.cleaned_data["body"])
            return redirect("conversation",pk=conversation.pk)
    else: form=MessageForm()
    return render(request,"portal/conversation.html",{"conversation":conversation,"job":job,"form":form,"new_conversation":True})

@login_required
def conversation(request,pk):
    thread=get_object_or_404(Conversation.objects.select_related("student","company","job"),pk=pk)
    if request.user not in (thread.student,thread.company): return redirect("inbox")
    if request.method=="POST":
        form=MessageForm(request.POST)
        if form.is_valid():
            Message.objects.create(conversation=thread,sender=request.user,body=form.cleaned_data["body"])
            return redirect("conversation",pk=thread.pk)
    else: form=MessageForm()
    thread.messages.filter(read_at__isnull=True).exclude(sender=request.user).update(read_at=timezone.now())
    return render(request,"portal/conversation.html",{"conversation":thread,"job":thread.job,"form":form})

@login_required
def notifications(request):
    if request.method=="POST":
        ApplicationNotification.objects.filter(recipient=request.user,pk=request.POST.get("notification_id")).update(is_read=True)
        return redirect("notifications")
    items=ApplicationNotification.objects.filter(recipient=request.user).select_related("application","application__job")
    return render(request,"portal/notifications.html",{"notifications":items})

@login_required
def toggle_saved_job(request,pk):
    if request.method!="POST": return redirect("job_detail",pk=pk)
    job=get_object_or_404(Job,pk=pk,is_active=True)
    saved,created=SavedJob.objects.get_or_create(user=request.user,job=job)
    if not created: saved.delete(); messages.info(request,"Job removed from saved jobs.")
    else: messages.success(request,"Job saved for later.")
    return _safe_back(request,"saved_jobs")

@login_required
def toggle_hidden_job(request,pk):
    if request.method!="POST": return redirect("job_detail",pk=pk)
    job=get_object_or_404(Job,pk=pk,is_active=True)
    hidden,created=HiddenJob.objects.get_or_create(user=request.user,job=job)
    if not created: hidden.delete(); messages.info(request,"Job is visible in your recommendations again.")
    else: messages.info(request,"This job will be hidden from your recommendations.")
    return _safe_back(request,"home")

def _safe_back(request,fallback):
    back=request.POST.get("next","") or request.META.get("HTTP_REFERER","")
    if back and url_has_allowed_host_and_scheme(back,allowed_hosts={request.get_host()},require_https=request.is_secure()):
        return redirect(back)
    return redirect(fallback)

@login_required
def saved_jobs(request):
    jobs=Job.objects.filter(saved_by__user=request.user,is_active=True).select_related("company","company__profile")
    return render(request,"portal/saved_jobs.html",{"jobs":jobs,"saved_page":True})

@login_required
def hidden_jobs(request):
    hidden=HiddenJob.objects.filter(user=request.user).select_related("job","job__company")
    return render(request,"portal/hidden_jobs.html",{"hidden_jobs":hidden})

def company_reviews(request):
    if request.method=="POST" and not request.user.is_authenticated:
        return redirect("login")
    if request.method=="POST":
        form=CompanyReviewForm(request.POST,user=request.user)
        if form.is_valid():
            review=form.save(commit=False); review.reviewer=request.user; review.save()
            messages.success(request,"Your company review has been posted.")
            return redirect("company_reviews")
    else: form=CompanyReviewForm(user=request.user) if request.user.is_authenticated else None
    company_query=request.GET.get("q","").strip()
    company_id=request.GET.get("company")

    companies=(
        User.objects.filter(profile__role="company")
        .select_related("profile")
        .annotate(
            average_rating=Avg("company_reviews__rating"),
            review_count=Count("company_reviews",distinct=True),
            open_job_count=Count("job_posts",filter=Q(job_posts__is_active=True),distinct=True),
        )
        .order_by("profile__company_name","username")
    )
    if company_query:
        companies=companies.filter(
            Q(profile__company_name__icontains=company_query)
            | Q(profile__location__icontains=company_query)
            | Q(username__icontains=company_query)
        )

    companies=Paginator(companies,20).get_page(request.GET.get("page"))
    selected_company=None
    if company_id:
        selected_company=User.objects.filter(profile__role="company").select_related("profile").annotate(
            average_rating=Avg("company_reviews__rating"),
            review_count=Count("company_reviews",distinct=True),
            open_job_count=Count("job_posts",filter=Q(job_posts__is_active=True),distinct=True),
        ).filter(pk=company_id).first()
    if selected_company is None and companies:
        selected_company=companies[0]

    selected_jobs=Job.objects.none()
    selected_salaries=[]
    selected_reviews=CompanyReview.objects.none()
    if selected_company:
        selected_jobs=Job.objects.filter(company=selected_company,is_active=True).order_by("-created_at")[:4]
        selected_salaries=list(Job.objects.filter(company=selected_company,is_active=True).exclude(salary="").values_list("salary",flat=True).distinct()[:3])
        selected_reviews=CompanyReview.objects.filter(company=selected_company).select_related("reviewer","reviewer__profile")[:10]

    return render(request,"portal/reviews.html",{
        "form":form,
        "reviews":CompanyReview.objects.select_related("company","reviewer","company__profile"),
        "has_companies":form.fields["company"].queryset.exists() if form else False,
        "companies":companies,
        "company_query":company_query,
        "selected_company":selected_company,
        "selected_jobs":selected_jobs,
        "selected_salaries":selected_salaries,
        "selected_reviews":selected_reviews,
    })

def company_detail(request,pk):
    get_object_or_404(User,pk=pk,profile__role="company")
    return redirect(f"/company-reviews/?company={pk}")

def salary_guide(request):
    jobs=Job.objects.filter(is_active=True).exclude(salary="").select_related("company","company__profile")
    return render(request,"portal/salary_guide.html",{"jobs":jobs})

@login_required
def account_page(request,slug):
    pages={
        "settings":{"title":"Account settings","intro":"Manage your account details and keep your profile up to date.","action":"Edit your profile","url":"profile_edit"},
        "matching":{"title":"Matching data","intro":"Your skills, education, and location help surface relevant jobs.","action":"Update matching details","url":"profile_edit"},
        "help":{"title":"Help center","intro":"Need help? Update your profile, browse jobs, or contact the company that posted an opportunity using the details in its listing.","action":"Browse jobs","url":"job_list"},
        "privacy":{"title":"Privacy center","intro":"Your profile and application information is used to support your job search. You can review and edit the profile information associated with your account at any time.","action":"Review profile data","url":"profile_edit"},
        "language":{"title":"Country and language","intro":"Choose your preferred country and language for this browsing session.","action":"Save preference","url":""},
    }
    if slug not in pages: return redirect("dashboard")
    page=pages[slug]
    if slug=="language" and request.method=="POST":
        request.session["site_country"]=request.POST.get("country","IN")
        request.session["site_language"]=request.POST.get("language","en")
        messages.success(request,"Your browsing preference has been saved.")
    return render(request,"portal/account_page.html",{"page":page,"slug":slug,"country":request.session.get("site_country","IN"),"language":request.session.get("site_language","en")})
@login_required
def dashboard(request):
    if request.user.profile.role=="company":
        return render(request,"portal/company.html",{"jobs":Job.objects.filter(company=request.user),"applications":Application.objects.filter(job__company=request.user).select_related("job","student")})
    return render(request,"portal/student.html",{"applications":Application.objects.filter(student=request.user).select_related("job")})
@login_required
def profile_edit(request):
    form=ProfileForm(request.POST or None,request.FILES or None,instance=request.user.profile)
    if request.method=="POST" and form.is_valid(): form.save(); messages.success(request,"Profile updated."); return redirect("dashboard")
    return render(request,"portal/form.html",{"form":form,"heading":"Edit profile"})

@login_required
def resume_builder(request):
    if request.user.profile.role!="student": return redirect("dashboard")
    profile=request.user.profile
    form=ResumeForm(request.POST or None,request.FILES or None,instance=profile,user=request.user)
    if request.method=="POST" and form.is_valid():
        form.save(); messages.success(request,"Your resume has been updated.")
        return redirect("resume_builder")
    sections=[
        ("Contact details",bool(profile.full_name and request.user.email and profile.phone and profile.location)),
        ("Professional headline",bool(profile.headline)),
        ("Summary",bool(profile.summary)),
        ("Education",bool(profile.education)),
        ("Experience",bool(profile.experience)),
        ("Skills",bool(profile.skills)),
        ("Projects",bool(profile.projects)),
    ]
    completed=sum(1 for _,done in sections if done)
    return render(request,"portal/resume_builder.html",{"form":form,"profile":profile,"sections":sections,"completion":round(completed*100/len(sections))})
@login_required
def job_create(request):
    if request.user.profile.role!="company": return redirect("dashboard")
    form=JobForm(request.POST or None)
    if request.method=="POST" and form.is_valid():
        obj=form.save(commit=False); obj.company=request.user; obj.save(); messages.success(request,"Opportunity posted."); return redirect("dashboard")
    return render(request,"portal/form.html",{"form":form,"heading":"Post a job or internship"})
@login_required
def job_edit(request,pk):
    obj=get_object_or_404(Job,pk=pk,company=request.user); form=JobForm(request.POST or None,instance=obj)
    if request.method=="POST" and form.is_valid(): form.save(); return redirect("dashboard")
    return render(request,"portal/form.html",{"form":form,"heading":"Edit opportunity"})
@login_required
def job_delete(request,pk):
    obj=get_object_or_404(Job,pk=pk,company=request.user)
    if request.method=="POST": obj.delete()
    return redirect("dashboard")
@login_required
def apply_job(request,pk):
    job=_get_open_job(pk)
    if request.user.profile.role!="student": return redirect("job_detail",pk=pk)
    if Application.objects.filter(job=job,student=request.user).exists(): return redirect("dashboard")
    form=ApplicationForm(request.POST or None)
    if request.method=="POST" and form.is_valid():
        app=form.save(commit=False); app.job=job; app.student=request.user; app.save()
        messages.success(request,"Demo application saved; it was not sent to a real employer." if job.is_demo else "Application submitted.")
        return redirect("dashboard")
    return render(request,"portal/form.html",{"form":form,"heading":"Apply for "+job.title,"demo_listing":job.is_demo})
@login_required
def update_application(request,pk,status):
    app=get_object_or_404(Application,pk=pk,job__company=request.user)
    if request.user.profile.role=="company" and status in ["Shortlisted","Accepted","Rejected","Pending"]:
        if app.status!=status:
            app.status=status
            app.save(update_fields=["status"])
            ApplicationNotification.objects.create(recipient=app.student,application=app,text=f"Your application for {app.job.title} is now {status.lower()}.")
    return redirect("dashboard")
