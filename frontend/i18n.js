/* Interconnect – Amharic / English switch.  Add new words to DICT (English -> Amharic). */
(function () {
  var DICT = {
  // landing / auth
  '🌾 Central Ethiopia Agricultural Network':'🌾 የማዕከላዊ ኢትዮጵያ ግብርና መረብ','Direct Farm':'ከእርሻ','to':'ወደ','City':'ከተማ','Trade.':'ንግድ።',
  'Interconnect Portal bridges agricultural cooperatives with city hotels and wholesalers — eliminating middlemen, improving prices, and building transparent supply chains.':'ኢንተርኮኔክት ፖርታል የግብርና ኅብረት ሥራ ማኅበራትን ከከተማ ሆቴሎችና ከጅምላ ነጋዴዎች ጋር ያገናኛል — ደላሎችን ያስወግዳል፣ ዋጋን ያሻሽላል፣ ግልጽ የአቅርቦት ሰንሰለት ይገነባል።',
  'Cooperatives':'ኅብረት ሥራ ማኅበራት','Buyers':'ገዢዎች','Traded Monthly':'በወር የሚነገድ',
  'Agricultural Supply Chain Portal — Hosanna, Ethiopia':'የግብርና አቅርቦት ሰንሰለት ፖርታል — ሆሳዕና፣ ኢትዮጵያ','Sign in to your account':'ወደ መለያዎ ይግቡ',
  'Resend verification email':'የማረጋገጫ ኢሜይል እንደገና ላክ','Cooperative':'ኅብረት ሥራ ማኅበር','Hotel Manager':'የሆቴል ሥራ አስኪያጅ','Wholesaler':'ጅምላ ነጋዴ','Logistics':'ሎጂስቲክስ','System Admin':'የሲስተም አስተዳዳሪ','Cooperative Admin':'የማኅበር አስተዳዳሪ',
  'Email or Phone Number':'ኢሜይል ወይም ስልክ ቁጥር','Password':'የይለፍ ቃል','Forgot password?':'የይለፍ ቃል ረስተዋል?','Sign In →':'ግባ →',"Don't have an account?":'መለያ የለዎትም?','Create one':'ይፍጠሩ',
  'Reset your password':'የይለፍ ቃልዎን ዳግም ያስጀምሩ','Enter the email you registered with. We will send you a link to choose a new password.':'የተመዘገቡበትን ኢሜይል ያስገቡ። አዲስ የይለፍ ቃል የሚመርጡበት ሊንክ እንልክልዎታለን።',
  'Email':'ኢሜይል','Send reset link':'የማስጀመሪያ ሊንክ ላክ','← Back to sign in':'← ወደ መግቢያ ተመለስ','Choose a new password':'አዲስ የይለፍ ቃል ይምረጡ','New password':'አዲስ የይለፍ ቃል',
  'At least 8 characters, with letters and numbers.':'ቢያንስ 8 ቁምፊዎች፣ ፊደላትና ቁጥሮችን የያዘ።','Confirm new password':'አዲሱን የይለፍ ቃል ያረጋግጡ','Update password':'የይለፍ ቃል አድስ',
  'Create your account — Hosanna, Ethiopia':'መለያዎን ይፍጠሩ — ሆሳዕና፣ ኢትዮጵያ','Register':'ይመዝገቡ','I am registering as':'የምመዘገበው እንደ','Full Name':'ሙሉ ስም','Organization / Business':'ድርጅት / ንግድ',
  'Phone Number':'ስልክ ቁጥር','Email Address':'የኢሜይል አድራሻ','Gender':'ፆታ','♂ Male':'♂ ወንድ','♀ Female':'♀ ሴት','Min. 8 characters with letters & numbers':'ቢያንስ 8 ቁምፊዎች (ፊደልና ቁጥር)','Confirm Password':'የይለፍ ቃል ያረጋግጡ',
  'I agree to the':'እስማማለሁ፦','Terms of Service':'የአገልግሎት ውሎች','and':'እና','Privacy Policy':'የግላዊነት ፖሊሲ','of Interconnect Portal.':'የኢንተርኮኔክት ፖርታል።','Create Account →':'መለያ ፍጠር →','Already have an account?':'መለያ አለዎት?','Sign in':'ይግቡ',
  // shell
  'Supply Chain Portal':'የአቅርቦት ሰንሰለት ፖርታል','Signed in as':'የገቡት እንደ','Overview':'አጠቃላይ ዕይታ','Dashboard':'ዳሽቦርድ','Products':'ምርቶች','Orders':'ትዕዛዞች','Operations':'ሥራዎች','Payments':'ክፍያዎች','Messages':'መልዕክቶች','Reviews':'ግምገማዎች',
  'Insights':'ግንዛቤዎች','Analytics':'ትንታኔ','User Management':'የተጠቃሚ አስተዳደር','Audit Log':'የኦዲት መዝገብ','Admin Panel':'የአስተዳዳሪ ፓነል','Account':'መለያ','My Profile':'የእኔ መገለጫ','Notifications':'ማሳወቂያዎች','Mark all as read':'ሁሉንም እንደተነበበ አድርግ',
  'Loading notifications...':'ማሳወቂያዎች በመጫን ላይ...','Please verify your email address.':'እባክዎ የኢሜይል አድራሻዎን ያረጋግጡ።','We sent a link to':'ሊንክ ልከናል ወደ','Resend link':'ሊንክ እንደገና ላክ',
  "Here's what's happening in your cooperative today.":'ዛሬ በማኅበርዎ ውስጥ የሚሆነው ይኸው።','+ List Product':'+ ምርት ዘርዝር','Active Listings':'ንቁ ዝርዝሮች','Pending Orders':'በመጠባበቅ ላይ ያሉ ትዕዛዞች','Sales (Month)':'ሽያጭ (ወር)','Low Stock Items':'አነስተኛ ክምችት ያላቸው',
  'Recent Orders':'የቅርብ ጊዜ ትዕዛዞች','View all →':'ሁሉንም እይ →','Loading…':'በመጫን ላይ…','Weekly Sales':'ሳምንታዊ ሽያጭ','Last 7 days':'ያለፉት 7 ቀናት','Total, last 7 days':'ጠቅላላ፣ ያለፉት 7 ቀናት','Activity Feed':'የእንቅስቃሴ ዝርዝር','Inventory Health':'የክምችት ጤና',
  'Product Listings':'የምርት ዝርዝሮች','Manage your agricultural products':'የግብርና ምርቶችዎን ያስተዳድሩ','Browse products from cooperatives':'ከማኅበራት ምርቶችን ይመልከቱ','+ Add Product':'+ ምርት ጨምር','Search Product':'ምርት ፈልግ','Category':'ምድብ','All Categories':'ሁሉም ምድቦች',
  'Vegetables':'አትክልት','Grains':'እህል','Fruits':'ፍራፍሬ','Dairy':'የወተት ምርት','Poultry':'የዶሮ እርባታ','Other':'ሌላ','Location':'አካባቢ','Quality Grade':'የጥራት ደረጃ','All Grades':'ሁሉም ደረጃዎች','Grade A':'ደረጃ A','Grade B':'ደረጃ B','Grade C':'ደረጃ C',
  'Sort by Price':'በዋጋ ደርድር','Default':'ነባሪ','Low → High':'ዝቅ → ከፍ','High → Low':'ከፍ → ዝቅ','Clear':'አጽዳ','Search and filters apply to products from the database.':'ፍለጋና ማጣሪያዎች በመረጃ ቋቱ ውስጥ ባሉ ምርቶች ላይ ይሠራሉ።','Loading products...':'ምርቶች በመጫን ላይ...',
  'Order Management':'የትዕዛዝ አስተዳደር','View and manage your orders':'ትዕዛዞችዎን ይመልከቱና ያስተዳድሩ','⬇ Export CSV':'⬇ CSV አውርድ','↓ Export CSV':'↓ CSV አውርድ','↻ Refresh':'↻ አድስ','Search Orders':'ትዕዛዞችን ፈልግ','Status':'ሁኔታ','All Statuses':'ሁሉም ሁኔታዎች',
  'Pending':'በመጠባበቅ ላይ','Confirmed':'ተረጋግጧል','In Transit':'በመንገድ ላይ','Delivered':'ደርሷል','Rejected':'ውድቅ ተደርጓል','Cancelled':'ተሰርዟል','Orders are loaded from MySQL.':'ትዕዛዞች ከ MySQL ይጫናሉ።','Loading orders...':'ትዕዛዞች በመጫን ላይ...',
  'Order ID':'የትዕዛዝ ቁጥር','Buyer':'ገዢ','Product':'ምርት','Amount':'መጠን','Delivery':'ርክክብ','Action':'ተግባር','Logistics & Delivery':'ሎጂስቲክስና ርክክብ','Track order delivery progress':'የትዕዛዝ ርክክብ ሂደትን ይከታተሉ',
  'Active Shipments':'ንቁ ጭነቶች','Pending Confirmation':'ማረጋገጫ በመጠባበቅ ላይ','Loading delivery information...':'የርክክብ መረጃ በመጫን ላይ...','Delivery Tracking':'የርክክብ ክትትል','Shipment':'ጭነት','Order / Product':'ትዕዛዝ / ምርት','Destination':'መድረሻ','Delivery Date':'የርክክብ ቀን','Progress':'ሂደት','Contact':'አግኝ','Loading deliveries...':'ርክክቦች በመጫን ላይ...',
  'My Active Jobs':'ንቁ ሥራዎቼ','Open / Offered Jobs':'ክፍት / የቀረቡ ሥራዎች','Registered logistics providers':'የተመዘገቡ የሎጂስቲክስ አቅራቢዎች',
  'Payment Records':'የክፍያ መዝገቦች','Track payments connected to your orders':'ከትዕዛዞችዎ ጋር የተያያዙ ክፍያዎችን ይከታተሉ','Paid':'ተከፍሏል','Transactions':'ግብይቶች','Refunded':'ተመላሽ ተደርጓል','Search Payments':'ክፍያዎችን ፈልግ','Failed':'አልተሳካም','Payment records are linked to real orders.':'የክፍያ መዝገቦች ከእውነተኛ ትዕዛዞች ጋር ተያይዘዋል።',
  'Loading payment records...':'የክፍያ መዝገቦች በመጫን ላይ...','Reference':'ማጣቀሻ','Order / Buyer':'ትዕዛዝ / ገዢ','Method':'ዘዴ','Date':'ቀን','Loading payments...':'ክፍያዎች በመጫን ላይ...',
  'Direct communication with buyers and suppliers':'ከገዢዎችና ከአቅራቢዎች ጋር ቀጥተኛ ግንኙነት','New conversation…':'አዲስ ውይይት…','+ New Message':'+ አዲስ መልዕክት','Loading conversations...':'ውይይቶች በመጫን ላይ...','Select a conversation':'ውይይት ይምረጡ','Choose a contact to start messaging.':'መልዕክት ለመጀመር እውቂያ ይምረጡ።','Select a conversation to view messages.':'መልዕክቶችን ለማየት ውይይት ይምረጡ።','Send ↑':'ላክ ↑',
  'Reviews & Ratings':'ግምገማዎችና ደረጃዎች','Rate completed orders and view supplier feedback':'ለተጠናቀቁ ትዕዛዞች ደረጃ ይስጡ፣ የአቅራቢ አስተያየት ይመልከቱ','Average Rating':'አማካይ ደረጃ','Total Reviews':'ጠቅላላ ግምገማዎች','5-Star Reviews':'5 ኮከብ ግምገማዎች','Pending Reviews':'በመጠባበቅ ላይ ያሉ ግምገማዎች',
  'Orders Ready for Review':'ለግምገማ ዝግጁ ትዕዛዞች','Loading completed orders...':'የተጠናቀቁ ትዕዛዞች በመጫን ላይ...','Recent Reviews':'የቅርብ ጊዜ ግምገማዎች','Loading reviews...':'ግምገማዎች በመጫን ላይ...',
  'Analytics & Reports':'ትንታኔና ሪፖርቶች','Real-time insights from your Interconnect database':'ከኢንተርኮኔክት መረጃ ቋትዎ የቅጽበት ግንዛቤዎች','Orders This Month':'የዚህ ወር ትዕዛዞች','Delivered Revenue':'ከደረሱ ትዕዛዞች ገቢ','Order Status Overview':'የትዕዛዝ ሁኔታ አጠቃላይ ዕይታ','Loading analytics...':'ትንታኔ በመጫን ላይ...',
  'Top Products by Revenue':'በገቢ ከፍተኛ ምርቶች','Quantity':'ብዛት','Revenue':'ገቢ','Loading...':'በመጫን ላይ...','System Summary':'የሲስተም ማጠቃለያ','⭐ Average rating:':'⭐ አማካይ ደረጃ፦','📝 Total reviews:':'📝 ጠቅላላ ግምገማዎች፦',
  'Search, review and manage every account':'ሁሉንም መለያዎች ይፈልጉ፣ ይመልከቱና ያስተዳድሩ','All roles':'ሁሉም ሚናዎች','All statuses':'ሁሉም ሁኔታዎች','Active':'ንቁ','Suspended':'ታግዷል','User':'ተጠቃሚ','Role':'ሚና','Joined':'የተቀላቀለበት','Actions':'ተግባራት','Loading users…':'ተጠቃሚዎች በመጫን ላይ…',
  'A record of administrator and security actions':'የአስተዳዳሪና የደኅንነት ተግባራት መዝገብ','All actions':'ሁሉም ተግባራት','Role changed':'ሚና ተቀይሯል','Account suspended':'መለያ ታግዷል','Account re-activated':'መለያ እንደገና ተከፍቷል','Announcement sent':'ማስታወቂያ ተልኳል','Password changed':'የይለፍ ቃል ተቀይሯል','Failed sign-in':'ያልተሳካ መግቢያ',
  'From':'ከ','To':'ወደ','When':'መቼ','Who':'ማን','Affected':'የተነካ','Details':'ዝርዝር','IP':'IP','Your account details and activity':'የመለያዎ ዝርዝርና እንቅስቃሴ','← My Profile':'← የእኔ መገለጫ','Loading profile…':'መገለጫ በመጫን ላይ…',
  'System management and oversight':'የሲስተም አስተዳደርና ቁጥጥር','Recent Registrations':'የቅርብ ጊዜ ምዝገባዎች','Name':'ስም','Type':'ዓይነት','Open Disputes':'ክፍት ክርክሮች','Platform Stats':'የፖርታል ስታቲስቲክስ','Total Users':'ጠቅላላ ተጠቃሚዎች','Hotels/Buyers':'ሆቴሎች/ገዢዎች','Products Listed':'የተዘረዘሩ ምርቶች','Order Value This Month':'የዚህ ወር የትዕዛዝ ዋጋ',
  'Announcements':'ማስታወቂያዎች','Send to: All users':'ለሁሉም ተጠቃሚዎች','Send to: Cooperatives only':'ለማኅበራት ብቻ','Send to: Hotels & Wholesalers only':'ለሆቴሎችና ለጅምላ ነጋዴዎች ብቻ','Send to: Logistics providers only':'ለሎጂስቲክስ አቅራቢዎች ብቻ','📢 Broadcast':'📢 ላክ','System Health':'የሲስተም ጤና','Server':'ሰርቨር','Database':'መረጃ ቋት','Sent Announcements':'የተላኩ ማስታወቂያዎች','Announcement':'ማስታወቂያ','Delivered to':'የደረሰው ለ','Read':'የተነበበ','Sent':'የተላከ',
  // modals
  '🌾 Add New Product':'🌾 አዲስ ምርት ጨምር','Product Name':'የምርት ስም','Select category':'ምድብ ይምረጡ','Price (ETB/unit)':'ዋጋ (ብር/አሃድ)','Available Quantity':'ያለ ብዛት','Unit':'አሃድ','Select unit':'አሃድ ይምረጡ','kg':'ኪ.ግ','ton':'ቶን','litre':'ሊትር','piece':'ቁራጭ','Select grade':'ደረጃ ይምረጡ','Harvest Date':'የመከር ቀን','Expiry Date':'የሚያበቃበት ቀን','Description':'መግለጫ','Product Photo':'የምርት ፎቶ','(optional)':'(አማራጭ)','Remove photo':'ፎቶ አስወግድ',
  'Cancel':'ሰርዝ','List Product':'ምርት ዘርዝር','Close':'ዝጋ','Copy link':'ሊንክ ቅዳ','📱 Verify your phone':'📱 ስልክዎን ያረጋግጡ','Send code':'ኮድ ላክ','6-digit code':'ባለ 6 አሃዝ ኮድ','The code works for 10 minutes.':'ኮዱ ለ10 ደቂቃ ይሠራል።','Resend code':'ኮድ እንደገና ላክ','Verify':'አረጋግጥ',
  '🔒 Change Password':'🔒 የይለፍ ቃል ቀይር','Current password':'አሁን ያለው የይለፍ ቃል','Change Password':'የይለፍ ቃል ቀይር','🏦 Bank Account':'🏦 የባንክ ሂሳብ','Bank':'ባንክ','Account holder name':'የሂሳብ ባለቤት ስም','Account number':'የሂሳብ ቁጥር','Save':'አስቀምጥ','👤 Edit Profile':'👤 መገለጫ አስተካክል','Organization':'ድርጅት','Phone':'ስልክ','About':'ስለ','Save Changes':'ለውጦችን አስቀምጥ',
  '🌾 Product Details':'🌾 የምርት ዝርዝር','📦 Order Product':'📦 ምርት እዘዝ','📦 Place Order':'📦 ትዕዛዝ አስገባ','Price / Unit':'ዋጋ / አሃድ','Order Quantity':'የትዕዛዝ ብዛት','Delivery Address':'የርክክብ አድራሻ','Payment Method':'የክፍያ ዘዴ','Select payment method':'የክፍያ ዘዴ ይምረጡ','Mobile Money':'ሞባይል ገንዘብ','Bank Transfer':'የባንክ ዝውውር','Cash on Delivery':'ሲደርስ በጥሬ ገንዘብ','Special Instructions':'ልዩ መመሪያዎች','Estimated Total':'ግምታዊ ጠቅላላ','Place Order':'ትዕዛዝ አስገባ',
  '📦 Order Details':'📦 የትዕዛዝ ዝርዝር','Action completed.':'ተግባሩ ተጠናቅቋል።','Decision':'ውሳኔ',
  // placeholders / titles
  '@Open menu':'@ምናሌ ክፈት','@Search products, orders…':'@ምርቶችን፣ ትዕዛዞችን ፈልግ…','@Notifications':'@ማሳወቂያዎች','@Search by product name...':'@በምርት ስም ፈልግ...','@e.g. Hosanna':'@ለምሳሌ ሆሳዕና','@Order ID, product or buyer...':'@የትዕዛዝ ቁጥር፣ ምርት ወይም ገዢ...','@Order ID, buyer, product...':'@የትዕዛዝ ቁጥር፣ ገዢ፣ ምርት...',
  '@Search conversations…':'@ውይይቶችን ፈልግ…','@Back to conversations':'@ወደ ውይይቶች ተመለስ','@Type a message…':'@መልዕክት ይጻፉ…','@Search name, organization, email or phone…':'@ስም፣ ድርጅት፣ ኢሜይል ወይም ስልክ ፈልግ…','@Search by name or details…':'@በስም ወይም በዝርዝር ፈልግ…','@Title (optional)':'@ርዕስ (አማራጭ)','@Write announcement…':'@ማስታወቂያ ይጻፉ…','@e.g. Fresh Tomatoes':'@ለምሳሌ ትኩስ ቲማቲም',
  '@Quality, harvest notes, special details…':'@ጥራት፣ የመከር ማስታወሻ፣ ልዩ ዝርዝሮች…','@Bank name':'@የባንክ ስም','@Name exactly as on the account':'@በሂሳቡ ላይ እንዳለ ስም','@Tell others about your cooperative or business…':'@ስለ ማኅበርዎ ወይም ንግድዎ ለሌሎች ይንገሩ…','@09XX XXX XXX':'@09XX XXX XXX',
  // logistics-contact.js
  'Contact':'አግኝ','Details':'ዝርዝር','View':'እይ','Open map':'ካርታ ክፈት','📍 Open map':'📍 ካርታ ክፈት','✓ Accept job':'✓ ሥራውን ተቀበል','✓ Accept':'✓ ተቀበል','Decline':'እምቢ በል','▶ Start delivery':'▶ ርክክብ ጀምር','Release':'ልቀቅ','✓ Mark delivered':'✓ እንደደረሰ ምልክት አድርግ','✓ Confirm received':'✓ መቀበሌን አረጋግጥ',
  '✓ Buyer confirmed receipt':'✓ ገዢው መቀበሉን አረጋግጧል','Waiting for buyer to confirm':'ገዢው እንዲያረጋግጥ በመጠበቅ ላይ','✓ Received':'✓ ተቀብሏል','✓ Delivery completed':'✓ ርክክብ ተጠናቋል','Accept the job to see contacts':'እውቂያዎችን ለማየት ሥራውን ይቀበሉ','Available once a logistics provider is chosen':'የሎጂስቲክስ አቅራቢ ከተመረጠ በኋላ ይገኛል',
  'Logistics provider is handling this':'የሎጂስቲክስ አቅራቢው እየተከታተለው ነው','🔎 Open job':'🔎 ክፍት ሥራ','📨 Offered to you':'📨 ለእርስዎ የቀረበ','🚚 Your delivery':'🚚 የእርስዎ ርክክብ','🔎 Open to all providers':'🔎 ለሁሉም አቅራቢዎች ክፍት',
  'No delivery jobs yet':'እስካሁን የርክክብ ሥራ የለም','When a cooperative requests a delivery, the job appears here.':'ማኅበር ርክክብ ሲጠይቅ ሥራው እዚህ ይታያል።','No deliveries found':'ምንም ርክክብ አልተገኘም','Orders will appear here after they are placed.':'ትዕዛዞች ከተሰጡ በኋላ እዚህ ይታያሉ።',
  'Accept delivery jobs, collect from the cooperative and deliver to the buyer':'የርክክብ ሥራዎችን ይቀበሉ፣ ከማኅበሩ ያንሱና ለገዢው ያድርሱ','Send confirmed orders for delivery and follow them to the buyer':'የተረጋገጡ ትዕዛዞችን ለርክክብ ይላኩና እስከ ገዢው ይከታተሉ','Track your orders and confirm when they arrive':'ትዕዛዞችዎን ይከታተሉ፣ ሲደርሱ ያረጋግጡ',
  'Delivery Dashboard':'የርክክብ ዳሽቦርድ','Your delivery jobs at a glance':'የርክክብ ሥራዎችዎ በጨረፍታ','Open jobs':'ክፍት ሥራዎች','Accepted (ready to start)':'የተቀበሉት (ለመጀመር ዝግጁ)','In transit':'በመንገድ ላይ','Completed':'የተጠናቀቁ','Open & offered jobs':'ክፍት እና የቀረቡ ሥራዎች','My active deliveries':'ንቁ ርክክቦቼ','All jobs →':'ሁሉም ሥራዎች →',
  'No open jobs right now.':'አሁን ክፍት ሥራ የለም።','No active deliveries.':'ንቁ ርክክብ የለም።','🚚 Choose logistics provider':'🚚 የሎጂስቲክስ አቅራቢ ምረጥ','🚚 Change provider':'🚚 አቅራቢ ቀይር','Send request':'ጥያቄ ላክ','Message':'መልዕክት','Call':'ደውል','Video call':'ቪዲዮ ጥሪ','Email':'ኢሜይል',
  'Product':'ምርት','Pick up from':'የሚነሳበት','Deliver to':'የሚደርስበት','Notes':'ማስታወሻ','Status':'ሁኔታ','Delivery date':'የርክክብ ቀን','Loading deliveries…':'ርክክቦች በመጫን ላይ…'
  };
  var PATTERNS = [
    [/^Welcome back, (.+?) 👋$/, 'እንኳን ደህና መጡ፣ $1 👋'],
    [/^Showing (\d+) of (\d+) (orders|products|payments)$/, function (m, a, b, w) { return 'ከ' + b + ' ' + ({orders:'ትዕዛዞች',products:'ምርቶች',payments:'ክፍያዎች'})[w] + ' ' + a + ' እየታዩ ነው'; }],
    [/^Showing (\d+) (orders|products|payments)$/, function (m, a, w) { return a + ' ' + ({orders:'ትዕዛዞች',products:'ምርቶች',payments:'ክፍያዎች'})[w] + ' እየታዩ ነው'; }],
    [/^(\d+) orders?$/, '$1 ትዕዛዞች'],
    [/^Accept delivery job (#ORD-\d+)\?$/, 'የርክክብ ሥራ $1 ይቀበሉ?'],
    [/^🚚 (.+)$/, null], // handled below only if exact match
    [/^Offered to (.+)$/, 'ቀርቧል ለ $1'],
    [/^From (.+)$/, 'ከ $1'],
    [/^Welcome, (.+)!$/, 'እንኳን ደህና መጡ፣ $1!']
  ];
  var LANG = 'en';
  try { LANG = localStorage.getItem('ic_lang') || 'en'; } catch (e) {}
  var orig = new WeakMap();      // text node -> original English
  var origAttr = new WeakMap();  // element -> {attr: original}
  var busy = false;
  var ATTRS = ['placeholder', 'title', 'aria-label'];

  function tr(text, isAttr) {
    var t = text.replace(/\s+/g, ' ').trim();
    if (!t) return null;
    var key = isAttr ? '@' + t : t;
    if (DICT[key]) return isAttr ? DICT[key].replace(/^@/, '') : DICT[key];
    for (var i = 0; i < PATTERNS.length; i++) {
      var p = PATTERNS[i]; if (!p[1]) continue;
      if (p[0].test(t)) return t.replace(p[0], p[1]);
    }
    return null;
  }
  function doNode(n) {
    if (n.nodeType === 3) {
      var par = n.parentNode;
      if (!par || par.nodeName === 'SCRIPT' || par.nodeName === 'STYLE' || par.nodeName === 'TEXTAREA') return;
      if (LANG === 'am') {
        var base = orig.has(n) ? orig.get(n) : n.nodeValue;
        var r = tr(base, false);
        if (r) {
          if (!orig.has(n)) orig.set(n, n.nodeValue);
          var lead = base.match(/^\s*/)[0], trail = base.match(/\s*$/)[0];
          var nv = lead + r + trail;
          if (n.nodeValue !== nv) n.nodeValue = nv;
        }
      } else if (orig.has(n)) { n.nodeValue = orig.get(n); orig.delete(n); }
    } else if (n.nodeType === 1) {
      if (n.nodeName === 'SCRIPT' || n.nodeName === 'STYLE') return;
      ATTRS.forEach(function (a) {
        if (!n.hasAttribute(a)) return;
        var o = origAttr.get(n) || {};
        if (LANG === 'am') {
          var base = a in o ? o[a] : n.getAttribute(a);
          var r = tr(base, true);
          if (r) { o[a] = base; origAttr.set(n, o); if (n.getAttribute(a) !== r) n.setAttribute(a, r); }
        } else if (a in o) { n.setAttribute(a, o[a]); delete o[a]; }
      });
      for (var c = n.firstChild; c; c = c.nextSibling) doNode(c);
    }
  }
  function apply() {
    busy = true;
    try { doNode(document.body); document.documentElement.lang = LANG === 'am' ? 'am' : 'en'; } finally { busy = false; }
    document.querySelectorAll('.lang-toggle').forEach(function (b) { b.textContent = LANG === 'am' ? 'EN' : 'አማ'; b.title = LANG === 'am' ? 'Switch to English' : 'ወደ አማርኛ ቀይር'; });
  }
  var pending = false;
  new MutationObserver(function (muts) {
    if (busy || LANG !== 'am') return;
    if (pending) return; pending = true;
    setTimeout(function () { pending = false; apply(); }, 30);
  }).observe(document.body, { childList: true, subtree: true, characterData: true });

  window.setLang = function (l) {
    LANG = l === 'am' ? 'am' : 'en';
    try { localStorage.setItem('ic_lang', LANG); } catch (e) {}
    apply();
  };
  window.toggleLang = function () { window.setLang(LANG === 'am' ? 'en' : 'am'); };

  // toggle buttons: landing page + topbar
  var css = document.createElement('style');
  css.textContent = '.lang-toggle{border:1px solid rgba(44,26,14,.2);background:#fff;color:var(--soil,#2c1a0e);border-radius:999px;padding:6px 12px;font-weight:700;font-size:13px;cursor:pointer;font-family:inherit;line-height:1}' +
    '.lang-toggle:hover{background:rgba(44,26,14,.06)}.lang-toggle.floating{position:fixed;top:12px;right:12px;z-index:60;box-shadow:0 2px 8px rgba(0,0,0,.15)}';
  document.head.appendChild(css);
  function mk(cls) { var b = document.createElement('button'); b.type = 'button'; b.className = 'lang-toggle ' + (cls || ''); b.onclick = window.toggleLang; return b; }
  var landing = document.getElementById('landingScreen');
  if (landing) landing.appendChild(mk('floating'));
  var tb = document.querySelector('.topbar-right');
  if (tb) tb.insertBefore(mk(), tb.firstChild);
  apply();
})();
