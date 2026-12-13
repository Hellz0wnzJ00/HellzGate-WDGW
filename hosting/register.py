"""Register only this fork's commands in one Discord server. No bot token saved."""
import getpass
import json
import urllib.request

def field(name,description):
    return dict(type=3,name=name,description=description,required=True,max_length=48)

def commands():
    category=field("category","Leaderboard")
    category.pop("max_length")
    category.update(required=False,choices=[dict(name=k.replace("_"," ").title(),value=k)
        for k in ("today","week","all_time","gangs","hunters")])
    rows=[
        ("stats","View a WDGWars player",[field("username","Player")]),
        ("compare","Compare WDGWars players",[field("username1","First player"),field("username2","Second player")]),
        ("leaderboards","Global WDGWars top 25",[category]),
        ("hellzgate","HellzGate roster totals",[]),
        ("teamtop","Rank the roster by captures in the last seven days",[]),
        ("help","Show the HellzGate WDGW field guide",[])]
    return [dict(name=n,description=d,options=o,type=1) for n,d,o in rows]

if __name__=="__main__":
    app=input("Application ID: ").strip()
    guild=input("Server ID: ").strip()
    if not (app.isdecimal() and guild.isdecimal()):raise SystemExit("Invalid ID")
    token=getpass.getpass("Dedicated Discord bot token: ").strip()
    endpoint=f"https://discord.com/api/v10/applications/{app}/guilds/{guild}/commands"
    for command in commands():
        req=urllib.request.Request(endpoint,json.dumps(command).encode(),headers={
            "Authorization":"Bot "+token,"Content-Type":"application/json"})
        with urllib.request.urlopen(req,timeout=12) as r:print("Registered /"+json.load(r)["name"])

