import requests
import urllib.parse
import time

# All 50 book entries from your SQL
books = [
    # 🌍 International Titles
    ("Project Hail Mary","Andy Weir","2021-05-04","A lone astronaut tries to save humanity.","Sci-Fi;Adventure"),
    ("It Ends with Us","Colleen Hoover","2016-08-02","A love story that explores strength and resilience.","Romance;Drama"),
    ("The Seven Husbands of Evelyn Hugo","Taylor Jenkins Reid","2017-06-13","A legendary actress reveals her glamorous and scandalous life.","Fiction;Romance"),
    ("The Hunger Games","Suzanne Collins","2008-09-14","Teens fight for survival in a televised competition.","Fiction;Dystopia;Adventure"),
    ("Catching Fire","Suzanne Collins","2009-09-01","The second book of The Hunger Games trilogy.","Fiction;Dystopia;Adventure"),
    ("Mockingjay","Suzanne Collins","2010-08-24","The rebellion comes to its explosive conclusion.","Fiction;Dystopia;Adventure"),
    ("Before We Were Strangers","Renée Carlino","2015-08-18","Two former lovers reconnect after 15 years apart.","Romance;Drama"),
    ("Every Day","David Levithan","2012-08-28","A person who wakes up in a different body each day falls in love.","Fiction;Romance;Fantasy"),
    ("The House of Hades","Rick Riordan","2013-10-08","The demigods journey through Tartarus in the Heroes of Olympus series.","Fantasy;Adventure;Mythology");

print("INSERT INTO books (title, author, published_date, description, genre, cover_url) VALUES")

for i, (title, author, date, desc, genre) in enumerate(books):
    query = urllib.parse.quote(f"{title} {author}")
    url = f"https://www.googleapis.com/books/v1/volumes?q={query}"
    
    try:
        res = requests.get(url).json()
        volume = res["items"][0]
        volume_id = volume["id"]
        cover_url = f"https://books.google.com/books/content?id={volume_id}&printsec=frontcover&img=1&zoom=1&source=gbs_api"
    except Exception as e:
        cover_url = "https://via.placeholder.com/200x300?text=No+Cover"
    
    # Escape single quotes for SQL
    sql_title = title.replace("'", "''")
    sql_author = author.replace("'", "''")
    sql_desc = desc.replace("'", "''")
    sql_genre = genre.replace("'", "''")
    
    comma = "," if i < len(books)-1 else ";"
    print(f"('{sql_title}','{sql_author}','{date}','{sql_desc}','{sql_genre}','{cover_url}'){comma}")
    
    time.sleep(0.2)  # small delay to avoid rate limits
