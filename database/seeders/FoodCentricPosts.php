<?php

namespace Database\Seeders;

/**
 * Public posts of instagram.com/foodcentric7, used with the owner's permission.
 * Likes and comments are the real public counts at READ_AT. Captions are shortened.
 * Covers are in the foodcentric folder, in the same order: reel-01.jpg, reel-02.jpg...
 */
class FoodCentricPosts
{
    public const USERNAME = 'foodcentric7';

    public const READ_AT = '2026-12-22 05:55:00';

    /** Shortcode, media ID, posted at (UTC), likes, comments, caption. */
    public const POSTS = [
        ['DhNb_m6hAdi', '4057021957697439586', '2026-12-21 12:05:26', 74, 12, "Paratha Queens: fresh stuffed parathas\nButter-loaded parathas, rice bowls and homestyle meals, cooked in front of you. Ahmedabad.\n#paratha #foodlovers"],
        ['DhK3LBwBhP3', '4056297064752354295', '2026-12-20 12:05:13', 69, 3, "Chocoholic Waffles: chocolate bowls and a strawberry menu\nTwo new menus. Bopal, Ahmedabad, 6 PM to 11:30 PM.\n#waffle #brownies"],
        ['DhIRyABB1XD', '4055569667228915139', '2026-12-19 12:00:00', 122, 8, "Halwa Mahal: hot gajar halwa with rabdi\nWinter dessert from ₹70. Open 10 PM to 1 AM, Ahmedabad.\n#GajarKaHalwa #HalwaMahal"],
        ['DhFuPbShUyB', '4054850409750416513', '2026-12-18 12:10:58', 51, 5, "Jungle Treat Cafe: unlimited food for ₹260\nWood-fired pizza, cheesy pasta and birthday parties.\n#pizza #woodfiredpizza"],
        ['DhDI3v7hk2f', '4054123104971410847', '2026-12-17 12:05:56', 35, 12, "Bheruji Soup: loaded manchurian soup for ₹70\nSpicy gravy, crispy noodles and toppings. South Bopal.\n#streetstyle"],
        ['DhAqWBnhpm3', '4053425896152275383', '2026-12-16 13:00:43', 26, 11, "Chocoberry Heaven: waffles or brownie bowl?\nFresh chocolate waffles and loaded brownie bowls. Ahmedabad.\n#chocolate #dessert"],
        ['Dg9_RF8hut0', '4052673491248802676', '2026-12-15 12:05:49', 30, 5, "Choco Berry: kids versus chocolate strawberries\nOne week of smiles at Mari Gold Circle, Bopal.\n#ChocolateStrawberry"],
        ['Dg6fx9NPUxm', '4051690587189759078', '2026-12-14 03:32:58', 27, 6, "Meenu's Kitchen: homestyle thali\nRice, dal and sabzi for anyone missing home food. Ahmedabad.\n#thali"],
        ['Dg3zzv1Bz2W', '4050934246263963030', '2026-12-13 02:30:15', 58, 6, "Fancy Chula Dosa: dosa made live\nCheesy toppings and a big final serving. Ahmedabad.\n#DosaLovers #AhmedabadStreetFood"],
        ['Dg1Pj-8BHh0', '4050211883347900532', '2026-12-12 02:35:02', 306, 11, "Apdi Vato: buy 1 get 1 on everything\nNaan pizza, momos, frankie and more. Vastrapur, open 24 hours.\n#ahmedabadfoodies #Vastrapur"],
        ['DgufshXBgAm', '4048312513971224614', '2026-12-09 11:41:20', 60, 11, "Creamyfy Cafe: dessert bowls from ₹100\nNutella, Biscoff and strawberry brownie bowls. Ahmedabad.\n#brownies #strawberry"],
        ['Dgr9qYoBNW5', '4047599883618932153', '2026-12-08 12:05:28', 52, 4, "Sainath Pav Bhaji: butter, cheese and a live tawa\nStreet food in South Bopal, Ahmedabad.\n#pavbhaji #StreetFoodIndia"],
    ];
}
