<div class="table">

<h1 style="text-align:center;">Safethree</h1>

<p style="text-align:justify;">
<strong>Safethree Management Information System (SMIS)</strong> is a modular PHP application framework
designed to simplify the development of complex information systems. The framework provides a platform
for building scalable applications by combining reusable modules and distributed services.
</p>

<p style="text-align:justify;">
Safethree allows developers to build powerful systems without rewriting common infrastructure.
Applications can be assembled using reusable components and plugins, making development faster,
cleaner, and easier to maintain.
</p>

<hr>

<h2>Development Philosophy</h2>

<p style="text-align:justify;">
Safethree follows the principle:
</p>

<h3 style="text-align:center;">"Simple, Safe, and Scalable"</h3>

<p style="text-align:justify;">
<strong><em>Simple</em></strong> means simplifying development. Safethree provides reusable
components and standardized patterns so developers can build modules quickly without writing
large amounts of boilerplate code.
</p>

<p style="text-align:justify;">
<strong><em>Safe</em></strong> means protecting communication and system integrity.
Safethree includes mechanisms that allow secure communication between distributed services
and applications.
</p>

<p style="text-align:justify;">
<strong><em>Scalable</em></strong> means the system can grow with increasing data
and user load. Safethree is designed to support distributed architecture so applications
can run across multiple servers when necessary.
</p>

<hr>

<h2>Service Oriented Architecture (SOA)</h2>

<p style="text-align:justify;">
Safethree is designed around a <strong>Service Oriented Architecture (SOA)</strong>.
Applications can communicate with each other through a mechanism called the
<strong>Safethree Server Bus</strong>.
</p>

<p style="text-align:justify;">
This allows multiple Safethree systems running on different servers
(called <em>Autonomous Systems</em>) to exchange data and services.
</p>

<p style="text-align:center;">
System A → Server Bus → System B
</p>

<p style="text-align:justify;">
Using this architecture, large systems can be separated into multiple services,
reducing the load on a single server and improving scalability and reliability.
</p>

<hr>

<h2>Modular Architecture</h2>

<p style="text-align:justify;">
Safethree uses a modular plugin-based architecture. The framework consists of a
<strong>core system</strong> and multiple <strong>plugins</strong>.
</p>

<p style="text-align:center;">
Safethree Core  
<br>│  
<br>├ System Plugins  
<br>│ ├ smis-administrator  
<br>│ ├ smis-tools  
<br>│ └ smis-serverbus  
<br>│  
<br>└ Business Plugins  
<br> ├ inventory  
<br> ├ accounting  
<br> ├ healthcare modules  
<br> ├ kiosk systems  
<br> └ custom applications  
</p>

<p style="text-align:justify;">
Plugins can be installed, removed, activated, or deactivated independently.
This allows the same modules to be reused across different projects.
For example, an inventory module may be used in a hospital system,
a procurement system, or a retail application.
</p>

<hr>

<h2>Technology</h2>

<p style="text-align:justify;">
Safethree is built using <strong>pure PHP</strong> with a focus on
<strong>Object-Oriented Programming (OOP)</strong>.
The framework integrates several open-source libraries for its user interface,
including <strong>jQuery</strong> and <strong>Bootstrap</strong>.
</p>

<p style="text-align:justify;">
All third-party libraries used by Safethree follow open-source licenses such as:
</p>

<ul>
<li>GPL License</li>
<li>MIT License</li>
<li>Apache License</li>
<li>BSD License</li>
<li>SIL Open Font License</li>
</ul>

<hr>

<h2>Vision</h2>

<p style="text-align:justify;">
Safethree aims to become a flexible platform capable of supporting many types
of information systems such as healthcare systems, kiosks, inventory platforms,
distributed services, and other enterprise applications.
</p>

<p style="text-align:justify;">
By combining modular architecture, reusable components, and distributed services,
Safethree allows developers to build complex systems that remain maintainable
and adaptable over time.
</p>

</div>
